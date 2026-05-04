<?php

namespace App\Jobs;

use App\Models\AuditLog;
use App\Models\Persona;
use App\Services\VoiceCloneService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * GDPR-compliant full deletion of a persona and all associated data.
 */
class DeletePersonaJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 300;

    public function __construct(
        private string $personaId,
        private ?string $elevenVoiceId,
        private int $userId
    ) {
        $this->onQueue('default');
    }

    public function handle(VoiceCloneService $voiceService): void
    {
        Log::info("DeletePersonaJob: Starting GDPR deletion", ['persona_id' => $this->personaId]);

        // 1. Delete voice from ElevenLabs
        if ($this->elevenVoiceId) {
            $voiceService->deleteVoice($this->elevenVoiceId);
        }

        // 2. Delete all audio files from Minio
        $audioPaths = DB::table('audio_samples')
            ->where('persona_id', $this->personaId)
            ->pluck('storage_path');

        foreach ($audioPaths as $path) {
            Storage::disk('s3')->delete($path);
        }

        // 3. Delete conversation audio files
        $conversationIds = DB::table('conversations')
            ->where('persona_id', $this->personaId)
            ->pluck('id');

        $messageAudioPaths = DB::table('conversation_messages')
            ->whereIn('conversation_id', $conversationIds)
            ->whereNotNull('audio_path')
            ->pluck('audio_path');

        foreach ($messageAudioPaths as $path) {
            Storage::disk('s3')->delete($path);
        }

        // 4. Delete profile photo
        $persona = Persona::withTrashed()->find($this->personaId);
        if ($persona?->profile_photo_path) {
            Storage::disk('s3')->delete($persona->profile_photo_path);
        }

        // 5. Cascade delete all DB records (handled by foreign key constraints + manual)
        DB::transaction(function () use ($conversationIds) {
            DB::table('conversation_messages')->whereIn('conversation_id', $conversationIds)->delete();
            DB::table('conversations')->where('persona_id', $this->personaId)->delete();
            DB::table('memory_chunks')->where('persona_id', $this->personaId)->delete();
            DB::table('audio_samples')->where('persona_id', $this->personaId)->delete();
            DB::table('consent_verifications')->where('persona_id', $this->personaId)->delete();
            DB::table('audit_logs')->where('persona_id', $this->personaId)->delete();
            Persona::withTrashed()->where('id', $this->personaId)->forceDelete();
        });

        // 6. Audit the deletion itself
        AuditLog::record('persona_deleted', $this->userId, null, null, [
            'deleted_persona_id' => $this->personaId,
            'voice_deleted' => !empty($this->elevenVoiceId),
        ]);

        Log::info("DeletePersonaJob: Complete — all data purged", ['persona_id' => $this->personaId]);
    }
}
