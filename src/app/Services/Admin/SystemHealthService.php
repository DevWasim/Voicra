<?php

namespace App\Services\Admin;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Redis;

class SystemHealthService
{
    public function snapshot(): array
    {
        return [
            'App Server' => ['status' => 'green', 'detail' => 'Laravel responding'],
            'Postgres' => $this->postgres(),
            'Redis' => $this->redis(),
            'Horizon Queue' => $this->cacheProbe('horizon:status', 'amber', 'Horizon status unavailable'),
            'Whisper Container' => $this->whisper(),
        ];
    }

    private function postgres(): array
    {
        try {
            DB::select('select 1');

            return ['status' => 'green', 'detail' => 'Connected'];
        } catch (\Throwable $exception) {
            return ['status' => 'red', 'detail' => $exception->getMessage()];
        }
    }

    private function redis(): array
    {
        try {
            Redis::ping();

            return ['status' => 'green', 'detail' => 'Connected'];
        } catch (\Throwable $exception) {
            return ['status' => 'red', 'detail' => $exception->getMessage()];
        }
    }

    private function whisper(): array
    {
        try {
            $started = microtime(true);
            $response = Http::timeout(2)->get(rtrim(config('voicra.whisper.url'), '/') . '/health');
            $latency = (int) ((microtime(true) - $started) * 1000);

            return [
                'status' => $response->successful() ? 'green' : 'amber',
                'detail' => $latency . ' ms',
            ];
        } catch (\Throwable $exception) {
            return ['status' => 'red', 'detail' => 'Unavailable'];
        }
    }

    private function cacheProbe(string $key, string $fallbackStatus, string $fallbackDetail): array
    {
        $value = Cache::get($key);

        return $value
            ? ['status' => 'green', 'detail' => (string) $value]
            : ['status' => $fallbackStatus, 'detail' => $fallbackDetail];
    }
}
