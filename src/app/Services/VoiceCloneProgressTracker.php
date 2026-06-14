<?php

namespace App\Services;

use Illuminate\Support\Facades\Redis;

/**
 * VoiceCloneProgressTracker
 *
 * Single source of truth for the live clone progress that the frontend polls.
 * Writes milestones to Redis as JSON {percent, label, eta_seconds} and keeps a
 * separate timing key used to interpolate a trustworthy ETA between checkpoints.
 *
 * Keys:
 *   voicra:clone:{persona}:progress  -> JSON payload
 *   voicra:clone:{persona}:timing    -> JSON map of percent => unix_ts
 *
 * All keys carry a TTL so a crashed job never leaves a stale bar forever, and all
 * reads tolerate missing/expired keys gracefully.
 */
class VoiceCloneProgressTracker
{
    private const TTL_SECONDS = 1800; // 30 min safety net

    public function progressKey(string $personaId): string
    {
        return "voicra:clone:{$personaId}:progress";
    }

    public function timingKey(string $personaId): string
    {
        return "voicra:clone:{$personaId}:timing";
    }

    /**
     * Record a milestone and recompute a smooth ETA.
     */
    public function set(string $personaId, int $percent, string $label): array
    {
        $percent = max(0, min(100, $percent));
        $now = microtime(true);

        $timing = $this->readTiming($personaId);
        $timing[(string) $percent] = $now;
        ksort($timing, SORT_NUMERIC);

        $payload = [
            'percent' => $percent,
            'label' => $label,
            'eta_seconds' => $this->estimateEta($timing, $percent),
        ];

        Redis::setex($this->progressKey($personaId), self::TTL_SECONDS, json_encode($payload));
        Redis::setex($this->timingKey($personaId), self::TTL_SECONDS, json_encode($timing));

        return $payload;
    }

    /**
     * Read current progress, or a safe default when the key is missing/expired.
     */
    public function get(string $personaId): array
    {
        $raw = Redis::get($this->progressKey($personaId));

        if (! $raw) {
            return ['percent' => 0, 'label' => 'Preparing…', 'eta_seconds' => null];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded)
            ? $decoded
            : ['percent' => 0, 'label' => 'Preparing…', 'eta_seconds' => null];
    }

    public function clear(string $personaId): void
    {
        Redis::del($this->progressKey($personaId), $this->timingKey($personaId));
    }

    private function readTiming(string $personaId): array
    {
        $raw = Redis::get($this->timingKey($personaId));
        $decoded = $raw ? json_decode($raw, true) : [];

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Linear interpolation: use observed pace (percent per second) across the
     * recorded checkpoints to project seconds remaining to 100%.
     */
    private function estimateEta(array $timing, int $percent): ?int
    {
        if ($percent >= 100 || count($timing) < 2) {
            return $percent >= 100 ? 0 : null;
        }

        $percents = array_map('intval', array_keys($timing));
        $times = array_values($timing);

        $firstPercent = $percents[0];
        $firstTime = $times[0];
        $lastPercent = end($percents);
        $lastTime = end($times);

        $percentDelta = $lastPercent - $firstPercent;
        $timeDelta = $lastTime - $firstTime;

        if ($percentDelta <= 0 || $timeDelta <= 0) {
            return null;
        }

        $secondsPerPercent = $timeDelta / $percentDelta;
        $remaining = (100 - $percent) * $secondsPerPercent;

        return max(1, (int) round($remaining));
    }
}
