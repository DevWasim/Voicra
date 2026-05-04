<?php

namespace App\Services;

use App\Models\Persona;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * MessengerParserService
 *
 * Parses Facebook Messenger JSON exports (from "Download Your Data").
 * Filters messages from the deceased person only.
 */
class MessengerParserService
{
    private int $chunkSize;
    private int $chunkOverlap;

    public function __construct()
    {
        $this->chunkSize = config('voicra.chunking.size', 500);
        $this->chunkOverlap = config('voicra.chunking.overlap', 50);
    }

    public function parse(string $jsonContent, Persona $persona): Collection
    {
        $data = json_decode($jsonContent, true);

        if (!$data) {
            throw new \InvalidArgumentException('Invalid Messenger JSON format');
        }

        // Facebook exports have messages in a "messages" array
        $rawMessages = $data['messages'] ?? [];

        $messages = collect($rawMessages)
            ->filter(function ($msg) use ($persona) {
                $sender = $msg['sender_name'] ?? '';
                // Facebook encodes names in UTF-8 with latin1 — fix encoding
                $sender = $this->fixFacebookEncoding($sender);
                return $persona->matchesSender($sender);
            })
            ->filter(function ($msg) {
                // Only text messages
                return isset($msg['content']) && !empty(trim($msg['content']));
            })
            ->filter(function ($msg) {
                $content = strtolower($msg['content'] ?? '');
                // Skip reactions and system messages
                return !str_contains($content, 'reacted') 
                    && !str_contains($content, 'set the nickname')
                    && !str_contains($content, 'changed the theme')
                    && !str_contains($content, 'named the group');
            })
            ->map(function ($msg) {
                $timestamp = isset($msg['timestamp_ms'])
                    ? date('Y-m-d H:i:s', $msg['timestamp_ms'] / 1000)
                    : null;

                return [
                    'timestamp' => $timestamp,
                    'sender' => $this->fixFacebookEncoding($msg['sender_name'] ?? 'Unknown'),
                    'text' => $this->fixFacebookEncoding($msg['content']),
                    'platform' => 'messenger',
                ];
            })
            ->sortBy('timestamp')
            ->values();

        Log::info("MessengerParser: {$messages->count()} messages extracted");
        return $this->chunk($messages);
    }

    /**
     * Fix Facebook's broken UTF-8 encoding (mojibake).
     */
    private function fixFacebookEncoding(string $text): string
    {
        return mb_convert_encoding($text, 'UTF-8', 'UTF-8');
    }

    private function chunk(Collection $messages): Collection
    {
        if ($messages->isEmpty()) return collect();

        $allText = $messages->map(fn($m) => ($m['timestamp'] ? "[{$m['timestamp']}] " : '') . $m['text'])->implode("\n");
        $words = preg_split('/\s+/', $allText);
        $total = count($words);
        $chunks = collect();
        $pos = 0;

        while ($pos < $total) {
            $end = min($pos + $this->chunkSize, $total);
            $chunkWords = array_slice($words, $pos, $end - $pos);
            $chunks->push([
                'raw_text' => implode(' ', $chunkWords),
                'token_count' => count($chunkWords),
                'metadata' => [
                    'timestamp' => $messages->first()['timestamp'] ?? null,
                    'sender' => $messages->first()['sender'] ?? null,
                    'platform' => 'messenger',
                    'context_tags' => ['messenger_export'],
                ],
            ]);
            $pos += ($this->chunkSize - $this->chunkOverlap);
        }

        return $chunks;
    }
}
