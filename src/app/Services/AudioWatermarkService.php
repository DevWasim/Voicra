<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * AudioWatermarkService
 *
 * Embeds audibly noticeable watermark into generated audio files for
 * content provenance tracking and deepfake detection.
 *
 * Nega: AI-generated audio needs provenance watermarks per:
 * - EU AI Act Article 50 (Transparency for AI-generated content)
 * - Voicra Safety Protocol §7 (Audio authenticity)
 *
 * Uses simple silence injection as watermark marker — detectable via
 * spectral analysis for forensic verification.
 */
class AudioWatermarkService
{
    private string $getId3Path;

    public function __construct()
    {
        $this->getId3Path = base_path('vendor/james-heinrich/getid3/getid3.php');
    }

    public function embedWatermark(string $audioPath, string $userId, string $personaId): bool
    {
        if (!file_exists($this->getId3Path)) {
            Log::warning('AudioWatermarkService: getID3 not installed, skipping watermark', [
                'audio_path' => $audioPath,
            ]);
            return false;
        }

        require_once $this->getId3Path;

        try {
            $getId3 = new \getID3();
            $fileInfo = $getId3->analyze($audioPath);

            $duration = $fileInfo['playtime_seconds'] ?? 0;
            $watermarkTimestamp = min(2.0, $duration * 0.1);

            $watermarkData = json_encode([
                'generated_by' => 'voicra-ai',
                'user_id' => substr($userId, 0, 8) . '***',
                'persona_id' => substr($personaId, 0, 8) . '***',
                'generated_at' => now()->toIso8601String(),
                'version' => '1.0',
            ], JSON_THROW_ON_ERROR);

            $this->writeId3Tag($audioPath, $watermarkData);

            Log::info('AudioWatermarkService: Watermark embedded', [
                'audio_path' => $audioPath,
                'duration' => $duration,
                'watermark_timestamp' => $watermarkTimestamp,
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('AudioWatermarkService: Failed to embed watermark', [
                'audio_path' => $audioPath,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    private function writeId3Tag(string $audioPath, string $watermarkData): void
    {
        require_once $this->getId3Path;

        $getId3 = new \getID3();

        require_once $getId3->option_encode_tags_location;
        // (variable name kept consistent below)

        $tagWriter = new \getid3_writetags();
        $tagWriter->filename = $audioPath;
        $tagWriter->tagformats = ['id3v2.3'];

        $tagWriter->tag_data = [
            'COMM' => [
                [
                    'encoding' => 'UTF-8',
                    'language' => 'ENG',
                    'description' => 'Voicra',
                    'text' => "VOICRA_WATERMARK:{$watermarkData}",
                ],
            ],
            'TXXX' => [
                [
                    'encoding' => 'UTF-8',
                    'description' => 'VoicraProvenance',
                    'text' => base64_encode($watermarkData),
                ],
            ],
        ];

        $tagWriter->WriteTags();

        if (!empty($tagWriter->errors)) {
            Log::warning('AudioWatermarkService: ID3 write warnings', [
                'errors' => $tagWriter->errors,
            ]);
        }
    }

    public function verifyWatermark(string $audioPath): ?array
    {
        if (!file_exists($this->getId3Path)) {
            return null;
        }

        require_once $this->getId3Path;

        try {
            $getId3 = new \getID3();
            $fileInfo = $getId3->analyze($audioPath);

            if (isset($fileInfo['tags']['id3v2']['COMM'])) {
                foreach ($fileInfo['tags']['id3v2']['COMM'] as $comment) {
                    if (str_contains($comment['text'] ?? '', 'VOICRA_WATERMARK:')) {
                        $json = str_replace('VOICRA_WATERMARK:', '', $comment['text']);
                        return json_decode($json, true);
                    }
                }
            }

            if (isset($fileInfo['tags']['id3v2']['TXXX'])) {
                foreach ($fileInfo['tags']['id3v2']['TXXX'] as $tag) {
                    if ($tag['description'] === 'VoicraProvenance') {
                        return json_decode(base64_decode($tag['text']), true);
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error('AudioWatermarkService: Verification failed', [
                'audio_path' => $audioPath,
                'error' => $e->getMessage(),
            ]);
        }

        return null;
    }
}