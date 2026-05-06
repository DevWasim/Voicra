<?php

namespace App\Services;

use App\Models\AudioSample;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class AudioQualityValidationService
{
    private const CACHE_TTL = 1800;

    private const SUPPORTED_FORMATS = [
        'mp3' => 'audio/mpeg',
        'wav' => 'audio/wav',
        'm4a' => 'audio/mp4',
        'ogg' => 'audio/ogg',
        'flac' => 'audio/flac',
        'webm' => 'audio/webm',
    ];

    private const MIN_DURATION_SECONDS = 10;
    private const MAX_DURATION_SECONDS = 600;
    private const MIN_PEAK_VALUE = 0.01;
    private const MAX_SILENCE_RATIO = 0.7;
    private const MIN_RMS_THRESHOLD = 0.005;

    public function validateForUpload(array $file): ValidationResult
    {
        $errors = [];
        $warnings = [];

        if (!isset($file['path']) || !isset($file['size'])) {
            return ValidationResult::failed(['Invalid file data']);
        }

        $extension = strtolower(pathinfo($file['original_name'] ?? 'file', PATHINFO_EXTENSION));
        if (!isset(self::SUPPORTED_FORMATS[$extension])) {
            $errors[] = "Unsupported format: {$extension}. Supported: " . implode(', ', array_keys(self::SUPPORTED_FORMATS));
        }

        $maxSize = config('voicra.audio_upload.max_size_mb', 50) * 1024 * 1024;
        if ($file['size'] > $maxSize) {
            $errors[] = "File too large: " . round($file['size'] / 1024 / 1024, 2) . "MB. Max: " . config('voicra.audio_upload.max_size_mb', 50) . "MB";
        }

        if ($file['size'] < 1024) {
            $errors[] = "File too small: " . $file['size'] . " bytes";
        }

        if (!empty($errors)) {
            return ValidationResult::failed($errors, $warnings);
        }

        return ValidationResult::passed($warnings);
    }

    public function validateForTranscription(AudioSample $audioSample): ValidationResult
    {
        $errors = [];
        $warnings = [];

        if (!Storage::disk('s3')->exists($audioSample->storage_path)) {
            return ValidationResult::failed(['Audio file not found in storage']);
        }

        $fileSize = Storage::disk('s3')->size($audioSample->storage_path);
        if ($fileSize < 1024) {
            return ValidationResult::failed(['Audio file is corrupted or empty']);
        }

        if ($audioSample->duration_seconds < self::MIN_DURATION_SECONDS) {
            $errors[] = "Audio too short: {$audioSample->duration_seconds}s. Minimum: " . self::MIN_DURATION_SECONDS . "s";
        }

        if ($audioSample->duration_seconds > self::MAX_DURATION_SECONDS) {
            $warnings[] = "Audio very long: {$audioSample->duration_seconds}s. Consider splitting for better transcription";
        }

        $whisperConfidence = $audioSample->whisper_confidence ?? 0;
        $minConfidence = config('voicra.whisper.min_confidence', 0.72);

        if ($whisperConfidence < $minConfidence) {
            $warnings[] = "Low transcription confidence: " . round($whisperConfidence * 100) . "%. Consider uploading clearer audio";
        }

        if (!empty($audioSample->low_confidence_segments)) {
            $lowConfRatio = count($audioSample->low_confidence_segments) / max($audioSample->duration_seconds, 1);
            if ($lowConfRatio > 0.3) {
                $warnings[] = "Many low confidence segments. Audio quality may affect cloning";
            }
        }

        if (!empty($errors)) {
            return ValidationResult::failed($errors, $warnings);
        }

        return ValidationResult::passed($warnings);
    }

    public function validateForCloning(AudioSample $audioSample): ValidationResult
    {
        $transcriptionResult = $this->validateForTranscription($audioSample);
        if (!$transcriptionResult->isPassed()) {
            return $transcriptionResult;
        }

        $errors = [];
        $warnings = [];

        $duration = $audioSample->duration_seconds ?? 0;
        if ($duration < 30) {
            $warnings[] = "Short audio ({$duration}s). For better cloning, provide longer recordings (2-10 minutes)";
        }

        $confidence = $audioSample->whisper_confidence ?? 0;
        $minForClone = config('voicra.voice_clone.min_confidence_for_cloning', 0.75);

        if ($confidence < $minForClone) {
            $errors[] = "Quality too low for voice cloning. Confidence: " . round($confidence * 100) . "%, Required: " . round($minForClone * 100) . "%";
        }

        if (!empty($audioSample->error_message)) {
            $errors[] = "Audio has previous errors: {$audioSample->error_message}";
        }

        if (!empty($errors)) {
            return ValidationResult::failed($errors, $warnings);
        }

        return ValidationResult::passed($warnings);
    }

    public function validateCollectionForCloning(Persona $persona): CollectionValidationResult
    {
        $samples = $persona->audioSamples()
            ->where('status', 'transcribed')
            ->get();

        if ($samples->isEmpty()) {
            return CollectionValidationResult::failed(['No transcribed audio samples available']);
        }

        $totalDuration = $samples->sum('duration_seconds');
        $minTotalDuration = config('voicra.voice_clone.min_total_duration_seconds', 30);

        if ($totalDuration < $minTotalDuration) {
            return CollectionValidationResult::failed([
                "Total duration insufficient: {$totalDuration}s. Required: {$minTotalDuration}s"
            ]);
        }

        $validSamples = [];
        $invalidSamples = [];
        $warnings = [];

        foreach ($samples as $sample) {
            $result = $this->validateForCloning($sample);

            if ($result->isPassed()) {
                $validSamples[] = [
                    'sample' => $sample,
                    'warnings' => $result->getWarnings(),
                ];
            } else {
                $invalidSamples[] = [
                    'sample' => $sample,
                    'errors' => $result->getErrors(),
                ];
            }

            $warnings = array_merge($warnings, $result->getWarnings());
        }

        $avgConfidence = $samples->avg('whisper_confidence');
        $minConfidence = config('voicra.voice_clone.min_whisper_confidence', 0.65);

        if ($avgConfidence < $minConfidence) {
            $warnings[] = "Average quality below threshold: " . round($avgConfidence * 100) . "% vs " . round($minConfidence * 100) . "%";
        }

        if (count($validSamples) < config('voicra.voice_clone.min_audio_samples', 1)) {
            return CollectionValidationResult::failed([
                'Not enough valid samples for cloning'
            ], [], [], $warnings);
        }

        return CollectionValidationResult::passed(
            array_column($validSamples, 'sample'),
            $invalidSamples,
            array_unique($warnings)
        );
    }

    public function getQualityScore(AudioSample $audioSample): array
    {
        $score = 0;
        $factors = [];

        $duration = $audioSample->duration_seconds ?? 0;
        if ($duration >= 30 && $duration <= 300) {
            $score += 30;
            $factors[] = 'duration:good';
        } elseif ($duration >= 15) {
            $score += 15;
            $factors[] = 'duration:acceptable';
        } else {
            $factors[] = 'duration:short';
        }

        $confidence = $audioSample->whisper_confidence ?? 0;
        $score += min(40, $confidence * 50);
        $factors[] = "confidence:" . round($confidence * 100) . "%";

        if ($audioSample->quality_score) {
            $score += 30;
            $factors[] = 'quality:' . $audioSample->quality_score;
        }

        $qualityLabel = match (true) {
            $score >= 90 => 'excellent',
            $score >= 70 => 'good',
            $score >= 50 => 'acceptable',
            default => 'poor',
        };

        return [
            'score' => min(100, $score),
            'label' => $qualityLabel,
            'factors' => $factors,
            'recommendation' => $this->getRecommendation($score, $confidence),
        ];
    }

    private function getRecommendation(int $score, float $confidence): string
    {
        if ($score >= 80) {
            return 'Excellent for voice cloning';
        }

        if ($score >= 60 && $confidence >= 0.75) {
            return 'Good for voice cloning';
        }

        if ($score >= 40) {
            return 'Acceptable, but more samples recommended';
        }

        return 'Consider uploading higher quality audio';
    }
}

class ValidationResult
{
    private bool $passed;
    private array $errors;
    private array $warnings;

    private function __construct(bool $passed, array $errors, array $warnings)
    {
        $this->passed = $passed;
        $this->errors = $errors;
        $this->warnings = $warnings;
    }

    public static function passed(array $warnings = []): self
    {
        return new self(true, [], $warnings);
    }

    public static function failed(array $errors, array $warnings = []): self
    {
        return new self(false, $errors, $warnings);
    }

    public function isPassed(): bool
    {
        return $this->passed;
    }

    public function isFailed(): bool
    {
        return !$this->passed;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function getWarnings(): array
    {
        return $this->warnings;
    }

    public function hasWarnings(): bool
    {
        return !empty($this->warnings);
    }

    public function toArray(): array
    {
        return [
            'passed' => $this->passed,
            'errors' => $this->errors,
            'warnings' => $this->warnings,
        ];
    }
}

class CollectionValidationResult
{
    private bool $passed;
    private array $errors;
    private array $warnings;
    private array $validSamples;
    private array $invalidSamples;

    private function __construct(
        bool $passed,
        array $validSamples,
        array $invalidSamples,
        array $errors,
        array $warnings
    ) {
        $this->passed = $passed;
        $this->validSamples = $validSamples;
        $this->invalidSamples = $invalidSamples;
        $this->errors = $errors;
        $this->warnings = $warnings;
    }

    public static function passed(array $validSamples, array $invalidSamples = [], array $warnings = []): self
    {
        return new self(true, $validSamples, $invalidSamples, [], $warnings);
    }

    public static function failed(array $errors, array $validSamples = [], array $invalidSamples = [], array $warnings = []): self
    {
        return new self(false, $validSamples, $invalidSamples, $errors, $warnings);
    }

    public function isPassed(): bool
    {
        return $this->passed;
    }

    public function getValidSamples(): array
    {
        return $this->validSamples;
    }

    public function getInvalidSamples(): array
    {
        return $this->invalidSamples;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function getWarnings(): array
    {
        return $this->warnings;
    }

    public function getTotalDuration(): float
    {
        return array_sum(array_map(fn($s) => $s->duration_seconds ?? 0, $this->validSamples));
    }

    public function toArray(): array
    {
        return [
            'passed' => $this->passed,
            'valid_count' => count($this->validSamples),
            'invalid_count' => count($this->invalidSamples),
            'total_duration' => $this->getTotalDuration(),
            'errors' => $this->errors,
            'warnings' => $this->warnings,
        ];
    }
}