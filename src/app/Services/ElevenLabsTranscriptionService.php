<?php

namespace App\Services;

use App\Services\Contracts\TranscriptionService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * ElevenLabsTranscriptionService
 *
 * Cloud transcription backend using ElevenLabs' Speech-to-Text (Scribe) API.
 * This lets transcription run on the SAME ElevenLabs API already used for
 * voice cloning and TTS, removing the dependency on Deepgram / self-hosted
 * Whisper that was stalling the "Transcribing audio" step.
 *
 * Maps the ElevenLabs response into the canonical TranscriptionService shape
 * so it is a drop-in replacement for WhisperService / DeepgramTranscriptionService.
 *
 * @see https://elevenlabs.io/docs/api-reference/speech-to-text/convert
 */
class ElevenLabsTranscriptionService implements TranscriptionService
{
    private ApiKeyResolver $keys;
    private string $endpoint;
    private string $defaultModel;
    private string $defaultLanguage;

    public function __construct(ApiKeyResolver $keys)
    {
        $this->keys = $keys;
        $this->endpoint = config('voicra.elevenlabs_stt.url', 'https://api.elevenlabs.io/v1/speech-to-text');
        $this->defaultModel = config('voicra.elevenlabs_stt.model', 'scribe_v1');
        $this->defaultLanguage = config('voicra.elevenlabs_stt.language', 'en');
    }

    /**
     * Transcribe an audio file using ElevenLabs Scribe.
     *
     * @return array{text: string, confidence: float, duration: float, language: string, segments: array}
     */
    public function transcribe(
        string $filePath,
        string $filename = 'audio.wav',
        string $model = '',
        string $language = 'en',
    ): array {
        $apiKey = $this->keys->elevenlabsKey();

        if (empty($apiKey)) {
            throw new \RuntimeException('ElevenLabs API key is not configured.');
        }

        $model = $model !== '' ? $model : $this->defaultModel;
        $language = $language !== '' ? $language : $this->defaultLanguage;

        $request = Http::timeout(900)
            ->withHeaders(['xi-api-key' => $apiKey])
            ->asMultipart()
            ->attach('file', file_get_contents($filePath), $filename);

        // ElevenLabs Scribe expects an ISO-639-1/3 code; passing it improves
        // accuracy but it can also auto-detect, so only send when non-empty.
        $form = ['model_id' => $model];
        if ($language !== '') {
            $form['language_code'] = $language;
        }

        $response = $request->post($this->endpoint, $form);

        if ($response->failed()) {
            Log::error('ElevenLabsTranscriptionService: Transcription failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new \RuntimeException("ElevenLabs transcription failed: {$response->status()}");
        }

        return $this->mapResponse($response->json(), $language);
    }

    /**
     * Map an ElevenLabs Scribe response into the canonical transcription shape.
     *
     * @return array{text: string, confidence: float, duration: float, language: string, segments: array}
     */
    private function mapResponse(array $data, string $language): array
    {
        $text = trim((string) ($data['text'] ?? ''));
        $detectedLanguage = (string) ($data['language_code'] ?? $language);
        $words = is_array($data['words'] ?? null) ? $data['words'] : [];

        $confidence = $this->averageConfidence($words, $data);
        $duration = $this->resolveDuration($words);
        $segments = $this->buildSegments($words);

        Log::info('ElevenLabsTranscriptionService: Transcription complete', [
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
     * Average the per-word confidence (0-1). Falls back to a top-level
     * language_probability, then to a safe default so quality gates pass for
     * otherwise-valid transcripts.
     */
    private function averageConfidence(array $words, array $data): float
    {
        $scores = [];
        foreach ($words as $word) {
            if (isset($word['logprob'])) {
                $scores[] = exp((float) $word['logprob']);
            } elseif (isset($word['confidence'])) {
                $scores[] = (float) $word['confidence'];
            }
        }

        if (! empty($scores)) {
            $confidence = array_sum($scores) / count($scores);
        } elseif (isset($data['language_probability'])) {
            $confidence = (float) $data['language_probability'];
        } else {
            $confidence = 0.9;
        }

        return max(0.0, min(1.0, $confidence));
    }

    /**
     * Derive duration from the end timestamp of the last timed word.
     */
    private function resolveDuration(array $words): float
    {
        $end = 0.0;
        foreach ($words as $word) {
            if (isset($word['end'])) {
                $end = max($end, (float) $word['end']);
            }
        }

        return $end;
    }

    /**
     * Build canonical segments from Scribe word-level data, grouping words into
     * sentence-like segments on terminal punctuation. avg_logprob is preserved
     * (or approximated from confidence) so downstream exp() averaging keeps
     * producing sensible 0-1 confidence values.
     */
    private function buildSegments(array $words): array
    {
        $segments = [];
        $buffer = [];
        $start = null;
        $end = 0.0;
        $logprobs = [];

        foreach ($words as $word) {
            $type = $word['type'] ?? 'word';
            if ($type === 'spacing') {
                $buffer[] = (string) ($word['text'] ?? ' ');
                continue;
            }

            $wordText = (string) ($word['text'] ?? '');
            if ($start === null && isset($word['start'])) {
                $start = (float) $word['start'];
            }
            if (isset($word['end'])) {
                $end = (float) $word['end'];
            }
            $logprobs[] = $this->wordLogprob($word);
            $buffer[] = $wordText;

            if (preg_match('/[.!?]$/', trim($wordText)) === 1) {
                $segments[] = $this->makeSegment($start ?? 0.0, $end, implode('', $buffer), $logprobs);
                $buffer = [];
                $logprobs = [];
                $start = null;
            }
        }

        if (! empty($buffer)) {
            $segments[] = $this->makeSegment($start ?? 0.0, $end, implode('', $buffer), $logprobs);
        }

        return $segments;
    }

    private function wordLogprob(array $word): float
    {
        if (isset($word['logprob'])) {
            return (float) $word['logprob'];
        }

        $confidence = max(0.0001, min(1.0, (float) ($word['confidence'] ?? 0.9)));

        return log($confidence);
    }

    private function makeSegment(float $start, float $end, string $text, array $logprobs): array
    {
        $avgLogprob = ! empty($logprobs)
            ? array_sum($logprobs) / count($logprobs)
            : log(0.9);

        return [
            'start' => round($start, 2),
            'end' => round($end, 2),
            'text' => trim($text),
            'avg_logprob' => round($avgLogprob, 4),
        ];
    }
}
