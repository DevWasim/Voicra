<?php

namespace App\Services;

use App\Services\Contracts\TranscriptionService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * DeepgramTranscriptionService
 *
 * Cloud transcription backend using Deepgram's prerecorded API. Provides a
 * fast, free-tier alternative to the self-hosted Whisper container with no
 * GPU requirement.
 *
 * Maps the Deepgram response into the canonical TranscriptionService shape so
 * it is a drop-in replacement for WhisperService::transcribe().
 *
 * @see https://developers.deepgram.com/reference/listen-remote
 */
class DeepgramTranscriptionService implements TranscriptionService
{
    private ApiKeyResolver $keys;
    private string $endpoint;
    private string $defaultModel;
    private string $defaultLanguage;

    public function __construct(ApiKeyResolver $keys)
    {
        $this->keys = $keys;
        $this->endpoint = config('voicra.deepgram.url', 'https://api.deepgram.com/v1/listen');
        $this->defaultModel = config('voicra.deepgram.model', 'nova-2');
        $this->defaultLanguage = config('voicra.deepgram.language', 'en');
    }

    /**
     * Transcribe an audio file using Deepgram.
     *
     * @return array{text: string, confidence: float, duration: float, language: string, segments: array}
     */
    public function transcribe(
        string $filePath,
        string $filename = 'audio.wav',
        string $model = '',
        string $language = 'en',
    ): array {
        $apiKey = $this->keys->deepgramKey();

        if (empty($apiKey)) {
            throw new \RuntimeException('Deepgram API key is not configured.');
        }

        $model = $model !== '' ? $model : $this->defaultModel;
        $language = $language !== '' ? $language : $this->defaultLanguage;

        // Deepgram options must be passed as URL query params. When a raw
        // request body is set, any array passed to post() is ignored.
        $url = $this->endpoint . '?' . http_build_query([
            'model' => $model,
            'language' => $language,
            'smart_format' => 'true',
            'punctuate' => 'true',
        ]);

        $response = Http::timeout(900)
            ->withHeaders([
                'Authorization' => "Token {$apiKey}",
                'Content-Type' => 'application/octet-stream',
            ])
            ->withBody(file_get_contents($filePath), 'application/octet-stream')
            ->post($url);

        if ($response->failed()) {
            Log::error('DeepgramTranscriptionService: Transcription failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new \RuntimeException("Deepgram transcription failed: {$response->status()}");
        }

        return $this->mapResponse($response->json(), $language);
    }

    /**
     * Map a Deepgram API response into the canonical transcription shape.
     *
     * @return array{text: string, confidence: float, duration: float, language: string, segments: array}
     */
    private function mapResponse(array $data, string $language): array
    {
        $alternative = data_get($data, 'results.channels.0.alternatives.0', []);

        $text = trim((string) ($alternative['transcript'] ?? ''));
        $confidence = (float) ($alternative['confidence'] ?? 0.0);
        $confidence = max(0.0, min(1.0, $confidence));
        $duration = (float) data_get($data, 'metadata.duration', 0.0);
        $detectedLanguage = (string) data_get($data, 'results.channels.0.detected_language', $language);

        $segments = $this->buildSegments($alternative);

        Log::info('DeepgramTranscriptionService: Transcription complete', [
            'chars' => strlen($text),
            'confidence' => round($confidence, 2),
            'duration' => round($duration, 1),
        ]);

        return [
            'text' => $text,
            'confidence' => round($confidence, 4),
            'duration' => round($duration, 2),
            'language' => $detectedLanguage ?: $language,
            'segments' => $segments,
        ];
    }

    /**
     * Build canonical segments from Deepgram paragraphs/words.
     *
     * avg_logprob is approximated from the segment confidence (log of the
     * confidence) so any downstream code that averages avg_logprob keeps
     * producing sensible 0-1 confidence values via exp().
     */
    private function buildSegments(array $alternative): array
    {
        $segments = [];

        $paragraphs = data_get($alternative, 'paragraphs.paragraphs', []);
        if (is_array($paragraphs) && ! empty($paragraphs)) {
            foreach ($paragraphs as $paragraph) {
                foreach (($paragraph['sentences'] ?? []) as $sentence) {
                    $segments[] = $this->makeSegment(
                        (float) ($sentence['start'] ?? 0.0),
                        (float) ($sentence['end'] ?? 0.0),
                        (string) ($sentence['text'] ?? ''),
                        (float) ($alternative['confidence'] ?? 0.0),
                    );
                }
            }

            if (! empty($segments)) {
                return $segments;
            }
        }

        // Fall back to word-level data.
        foreach (($alternative['words'] ?? []) as $word) {
            $segments[] = $this->makeSegment(
                (float) ($word['start'] ?? 0.0),
                (float) ($word['end'] ?? 0.0),
                (string) ($word['punctuated_word'] ?? $word['word'] ?? ''),
                (float) ($word['confidence'] ?? $alternative['confidence'] ?? 0.0),
            );
        }

        return $segments;
    }

    private function makeSegment(float $start, float $end, string $text, float $confidence): array
    {
        $confidence = max(0.0001, min(1.0, $confidence));

        return [
            'start' => round($start, 2),
            'end' => round($end, 2),
            'text' => trim($text),
            'avg_logprob' => round(log($confidence), 4),
        ];
    }
}
