<?php

namespace App\Jobs;

use App\Models\Persona;
use App\Services\AudioSplitterService;
use App\Services\VoiceCloneService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;

/**
 * VoiceEnhancementJob
 *
 * Runs in the background (default queue) after the fast Part 1 clone is ready.
 * Concatenates the full original audio (Part 1 + Part 2) and adds it in-place to
 * the existing ElevenLabs voice_id so the voice improves without disrupting any
 * live chat session. Publishes status to voicra:enhance:{id}:status.
 */
class VoiceEnhancementJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 300;

    private const STATUS_TTL = 3600;

    public function __construct(
        private Persona $persona,
        private string $workdir
    ) {
        $this->onConnection('redis')->onQueue('default');
    }

    public function handle(VoiceCloneService $voiceService, AudioSplitterService $splitter): void
    {
        $id = $this->persona->id;
        $statusKey = "voicra:enhance:{$id}:status";

        $this->persona->refresh();

        // Only enhance a usable basic voice; never block or break chat.
        if (! $this->persona->hasVoice() || $this->persona->voice_status === Persona::VOICE_FAILED) {
            Log::channel('voice_pipeline')->warning('VoiceEnhancementJob: skipped, no usable voice', ['persona_id' => $id]);
            return;
        }

        $disk = config('voicra.voice_pipeline.split_disk', 'local');
        $ext = collect(['mp3', 'm4a', 'wav', 'ogg', 'flac', 'webm'])
            ->first(fn ($e) => Storage::disk($disk)->exists("{$this->workdir}/part1.{$e}")) ?? 'mp3';

        $part1 = Storage::disk($disk)->path("{$this->workdir}/part1.{$ext}");
        $part2 = Storage::disk($disk)->path("{$this->workdir}/part2.{$ext}");

        if (! is_file($part1) || ! is_file($part2)) {
            Log::channel('voice_pipeline')->warning('VoiceEnhancementJob: split parts missing, skipping', [
                'persona_id' => $id,
                'workdir' => $this->workdir,
            ]);
            $splitter->cleanup($this->workdir);
            return;
        }

        Redis::setex($statusKey, self::STATUS_TTL, 'running');
        $this->persona->update(['voice_status' => Persona::VOICE_ENHANCING]);

        try {
            $full = $splitter->concat($id, $part1, $part2);

            if ($full === null) {
                throw new \RuntimeException('concat failed');
            }

            $ok = $voiceService->addSample($this->persona->eleven_voice_id, $full);

            if (! $ok) {
                throw new \RuntimeException('addSample returned false');
            }

            $this->persona->update(['voice_status' => Persona::VOICE_READY]);
            Redis::setex($statusKey, self::STATUS_TTL, 'done');

            Log::channel('voice_pipeline')->info('VoiceEnhancementJob: complete', ['persona_id' => $id]);
        } catch (\Throwable $e) {
            // Enhancement is best-effort: revert to the usable basic voice.
            $this->persona->update(['voice_status' => Persona::VOICE_READY_BASIC]);
            Redis::setex($statusKey, self::STATUS_TTL, 'done');

            Log::channel('voice_pipeline')->error('VoiceEnhancementJob: failed', [
                'persona_id' => $id,
                'error' => $e->getMessage(),
            ]);
        } finally {
            $splitter->cleanup($this->workdir);
        }
    }
}
