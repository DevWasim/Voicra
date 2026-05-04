<?php

namespace App\Services;

use App\Models\Persona;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * WhatsAppParserService
 *
 * Parses WhatsApp chat exports (.txt regex + Android JSON).
 * Filters deceased person's messages, strips system lines,
 * chunks into 500-token overlapping segments with 50-token overlap.
 */
class WhatsAppParserService
{
    private const TXT_REGEX = '/^\[?(\d{1,2}[\/\-\.]\d{1,2}[\/\-\.]\d{2,4}),?\s(\d{1,2}:\d{2}(?::\d{2})?(?:\s?[AP]M)?)\]?\s[-–]\s(.+?):\s(.+)$/m';

    private const SYSTEM_PATTERNS = [
        'messages and calls are end-to-end encrypted',
        'this message was deleted',
        '<media omitted>', 'media omitted',
        'image omitted', 'video omitted', 'audio omitted',
        'sticker omitted', 'document omitted',
        'missed voice call', 'missed video call',
        'created group', 'added you', 'left the group',
        'changed the subject', 'waiting for this message',
    ];

    private int $chunkSize;
    private int $chunkOverlap;

    public function __construct()
    {
        $this->chunkSize = config('voicra.chunking.size', 500);
        $this->chunkOverlap = config('voicra.chunking.overlap', 50);
    }

    public function parseTxtExport(string $content, Persona $persona): Collection
    {
        preg_match_all(self::TXT_REGEX, $content, $matches, PREG_SET_ORDER);

        $messages = collect($matches)
            ->filter(fn($m) => $persona->matchesSender(trim($m[3])))
            ->filter(fn($m) => !$this->isSystem(trim($m[4])))
            ->map(fn($m) => [
                'timestamp' => trim($m[1]) . ' ' . trim($m[2]),
                'sender' => trim($m[3]),
                'text' => trim($m[4]),
                'platform' => 'whatsapp',
            ])->values();

        Log::info("WhatsAppParser: {$messages->count()} messages extracted");
        return $this->chunk($messages, 'whatsapp');
    }

    public function parseJsonExport(string $json, Persona $persona): Collection
    {
        $data = json_decode($json, true);
        if (!$data || !isset($data['messages'])) {
            throw new \InvalidArgumentException('Invalid WhatsApp JSON: missing "messages"');
        }

        $messages = collect($data['messages'])
            ->filter(fn($m) => $persona->matchesSender($m['sender'] ?? $m['from'] ?? ''))
            ->filter(fn($m) => !empty($m['body'] ?? $m['text'] ?? '') && !$this->isSystem($m['body'] ?? $m['text'] ?? ''))
            ->map(fn($m) => [
                'timestamp' => $m['timestamp'] ?? $m['date'] ?? null,
                'sender' => $m['sender'] ?? $m['from'] ?? 'Unknown',
                'text' => $m['body'] ?? $m['text'] ?? '',
                'platform' => 'whatsapp',
            ])->values();

        return $this->chunk($messages, 'whatsapp');
    }

    private function isSystem(string $text): bool
    {
        $lower = strtolower(trim($text));
        foreach (self::SYSTEM_PATTERNS as $p) {
            if (str_contains($lower, $p)) return true;
        }
        return mb_strlen(trim($text)) <= 1;
    }

    private function chunk(Collection $messages, string $platform): Collection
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
                    'platform' => $platform,
                    'context_tags' => ['chat_export'],
                ],
            ]);
            $pos += ($this->chunkSize - $this->chunkOverlap);
        }

        return $chunks;
    }
}
