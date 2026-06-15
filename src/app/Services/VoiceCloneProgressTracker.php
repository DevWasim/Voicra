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
 *   voicra:clone:{persona}:started_at-> unix ts (float) of job start
 *   voicra:clone:avg_duration_ms     -> JSON list of the last N clone durations (ms)
 *
 * The ETA is computed from real data only: once two checkpoints exist it interpolates
 * the observed pace, and before that it seeds the estimate from the rolling average of
 * recent successful clones (never a hardcoded guess).
 *
 * All keys carry a TTL so a crashed job never leaves a stale bar forever, and all
 * reads tolerate missing/expired keys gracefully.
 */
class VoiceCloneProgressTracker
{
    private const TTL_SECONDS = 1800; // 30 min safety net
    private const AVG_KEY = 'voicra:clone:avg_duration_ms';

    public function progressKey(string $personaId): string
    {
        return "voicra:clone:{$personaId}:progress";
    }

    public function timingKey(string $personaId): string
    {
        return "voicra:clone:{$personaId}:timing";
    }

    public function startedAtKey(string $personaId): string
    {
        return "voicra:clone:{$personaId}:started_at";
    }

    /**
     * Mark the start of a clone job. Records the start timestamp used for elapsed-time
     * based ETAs and resets any stale timing data from a previous run.
     */
    public function start(string $personaId): void
    {
        $now = microtime(true);
        Redis::setex($this->startedAtKey($personaId), self::TTL_SECONDS, (string) $now);
        Redis::del($this->timingKey($personaId));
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
            'eta_seconds' => $this->estimateEta($personaId, $timing, $percent),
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
        Redis::del(
            $this->progressKey($personaId),
            $this->timingKey($personaId),
            $this->startedAtKey($personaId)
        );
    }

    /**
     * Record a completed clone's duration into the rolling average window.
     * Keeps only the last N (config voicra.voice_pipeline.eta_window) durations.
     */
    public function recordCompletedDuration(string $personaId, int $durationMs): void
    {
        if ($durationMs <= 0) {
            return;
        }

        $window = max(1, (int) config('voicra.voice_pipeline.eta_window', 20));
        $durations = $this->readDurations();
        $durations[] = $durationMs;

        if (count($durations) > $window) {
            $durations = array_slice($durations, -$window);
        }

        Redis::set(self::AVG_KEY, json_encode(array_values($durations)));
    }

    /**
     * The current rolling-average clone duration in milliseconds, or null when no
     * history exists yet.
     */
    public function averageDurationMs(): ?int
    {
        $durations = $this->readDurations();

        if (empty($durations)) {
            return null;
        }

        return (int) round(array_sum($durations) / count($durations));
    }

    private function readDurations(): array
    {
        $raw = Redis::get(self::AVG_KEY);
        $decoded = $raw ? json_decode($raw, true) : [];

        if (! is_array($decoded)) {
            return [];
        }

        return array_values(array_filter(array_map('intval', $decoded), fn ($d) => $d > 0));
    }

    private function elapsedSeconds(string $personaId): ?float
    {
        $raw = Redis::get($this->startedAtKey($personaId));

        if (! $raw) {
            return null;
        }

        $elapsed = microtime(true) - (float) $raw;

        return $elapsed >= 0 ? $elapsed : null;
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
    private function estimateEta(string $personaId, array $timing, int $percent): ?int
    {
        if ($percent >= 100) {
            return 0;
        }

        // Before two checkpoints exist, seed the ETA from real historical data:
        // (rolling-average total duration) minus elapsed time since job start.
        if (count($timing) < 2) {
            return $this->seedEta($personaId);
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

    /**
     * Seed an ETA from the rolling average of recent clone durations, adjusted for
     * elapsed time since the job started. Returns null when there is no history yet.
     */
    private function seedEta(string $personaId): ?int
    {
        $avgMs = $this->averageDurationMs();

        if ($avgMs === null) {
            return null;
        }

        $elapsed = $this->elapsedSeconds($personaId) ?? 0.0;
        $remaining = ($avgMs / 1000) - $elapsed;

        return max(1, (int) round($remaining));
    }
}
