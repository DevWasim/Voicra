<?php

namespace App\Jobs;

use App\Models\MemoryChunk;
use App\Models\Persona;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeneratePersonalitySummaryJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 120;

    public function __construct(
        private Persona $persona
    ) {
        $this->onConnection('redis')->onQueue('default');
    }

    public function handle(): void
    {
        Log::info("GeneratePersonalitySummaryJob: Starting", ['persona_id' => $this->persona->id]);

        // Get top 30 memory chunks by recency
        $chunks = $this->persona->memoryChunks()
            ->orderBy('created_at', 'desc')
            ->limit(30)
            ->get();

        if ($chunks->isEmpty()) {
            Log::warning("GeneratePersonalitySummaryJob: No memory chunks", ['persona_id' => $this->persona->id]);
            return;
        }

        $apiKey = app(\App\Services\ApiKeyResolver::class)->anthropicKey();
        if (!$apiKey) {
            Log::warning("GeneratePersonalitySummaryJob: No Anthropic API key configured");
            return;
        }

        $memoryText = $chunks->map(fn($c) => "[{$c->source_type}]: {$c->raw_text}")->implode("\n\n");

        $response = Http::withHeaders([
            'x-api-key' => $apiKey,
            'anthropic-version' => '2023-06-01',
            'Content-Type' => 'application/json',
        ])->timeout(90)->post('https://api.anthropic.com/v1/messages', [
            'model' => config('voicra.anthropic.model', 'claude-sonnet-4-20250514'),
            'max_tokens' => 800,
            'temperature' => 0.5,
            'system' => "You are analyzing messages and texts from a deceased person to build a personality profile for a memorial AI. Be respectful and thorough.",
            'messages' => [
                [
                    'role' => 'user',
                    'content' => "Based on these messages and texts from {$this->persona->name} (relationship: {$this->persona->relationship}), create a detailed personality summary covering:\n\n"
                        . "1. Speaking style (formal/casual, vocabulary, sentence length, humor type)\n"
                        . "2. Emotional patterns (warmth, directness, expressiveness)\n"
                        . "3. Common phrases or expressions they used\n"
                        . "4. Topics they cared about most\n"
                        . "5. How they showed love and support\n"
                        . "6. Their values and beliefs (as expressed in messages)\n\n"
                        . "Messages:\n{$memoryText}\n\n"
                        . "Write the summary in second person ('You speak in...', 'You tend to...') as instructions for an AI to emulate this person's style.",
                ],
            ],
        ]);

        if ($response->successful()) {
            $summary = $response->json('content.0.text', '');
            $this->persona->update(['personality_summary' => $summary]);
            Log::info("GeneratePersonalitySummaryJob: Summary generated", [
                'persona_id' => $this->persona->id,
                'length' => strlen($summary),
            ]);
        } else {
            Log::error("GeneratePersonalitySummaryJob: Claude API failed", [
                'status' => $response->status(),
            ]);
        }
    }
}
