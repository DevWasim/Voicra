<?php

namespace App\Services\Admin;

use Illuminate\Support\Facades\Http;

class ApiConnectivityService
{
    /**
     * Test connectivity for a given provider.
     *
     * @return array{status: string, latency_ms: int, detail: string}
     */
    public function test(string $provider, ?string $apiKey = null, array $extra = []): array
    {
        return match ($provider) {
            'anthropic' => $this->testAnthropic($apiKey),
            'openai' => $this->testOpenAI($apiKey),
            'gemini' => $this->testGemini($apiKey),
            'groq' => $this->testGroq($apiKey),
            'deepgram' => $this->testDeepgram($apiKey),
            'elevenlabs' => $this->testElevenLabs($apiKey),
            'whisper' => $this->testWhisper($extra['url'] ?? null),
            'minio' => $this->testMinio($extra),
            default => ['status' => 'error', 'latency_ms' => 0, 'detail' => 'Unknown provider'],
        };
    }

    private function testAnthropic(?string $apiKey): array
    {
        if (empty($apiKey)) {
            return ['status' => 'not_configured', 'latency_ms' => 0, 'detail' => 'No API key set'];
        }

        return $this->timedRequest(fn () => Http::timeout(8)
            ->withHeaders([
                'x-api-key' => $apiKey,
                'anthropic-version' => '2023-06-01',
                'content-type' => 'application/json',
            ])
            ->post('https://api.anthropic.com/v1/messages', [
                'model' => 'claude-3-haiku-20240307',
                'max_tokens' => 1,
                'messages' => [['role' => 'user', 'content' => 'ping']],
            ])
        );
    }

    private function testOpenAI(?string $apiKey): array
    {
        if (empty($apiKey)) {
            return ['status' => 'not_configured', 'latency_ms' => 0, 'detail' => 'No API key set'];
        }

        return $this->timedRequest(fn () => Http::timeout(8)
            ->withToken($apiKey)
            ->get('https://api.openai.com/v1/models')
        );
    }

    private function testGemini(?string $apiKey): array
    {
        if (empty($apiKey)) {
            return ['status' => 'not_configured', 'latency_ms' => 0, 'detail' => 'No API key set'];
        }

        return $this->timedRequest(fn () => Http::timeout(8)
            ->get('https://generativelanguage.googleapis.com/v1beta/models', [
                'key' => $apiKey,
            ])
        );
    }

    private function testGroq(?string $apiKey): array
    {
        if (empty($apiKey)) {
            return ['status' => 'not_configured', 'latency_ms' => 0, 'detail' => 'No API key set'];
        }

        return $this->timedRequest(fn () => Http::timeout(8)
            ->withToken($apiKey)
            ->get('https://api.groq.com/openai/v1/models')
        );
    }

    private function testDeepgram(?string $apiKey): array
    {
        if (empty($apiKey)) {
            return ['status' => 'not_configured', 'latency_ms' => 0, 'detail' => 'No API key set'];
        }

        return $this->timedRequest(fn () => Http::timeout(8)
            ->withHeaders(['Authorization' => "Token {$apiKey}"])
            ->get('https://api.deepgram.com/v1/projects')
        );
    }

    private function testElevenLabs(?string $apiKey): array
    {
        if (empty($apiKey)) {
            return ['status' => 'not_configured', 'latency_ms' => 0, 'detail' => 'No API key set'];
        }

        return $this->timedRequest(fn () => Http::timeout(8)
            ->withHeaders(['xi-api-key' => $apiKey])
            ->get('https://api.elevenlabs.io/v1/voices')
        );
    }

    private function testWhisper(?string $url): array
    {
        $url = $url ?: config('voicra.whisper.url', 'http://whisper:9000');

        return $this->timedRequest(fn () => Http::timeout(5)
            ->get(rtrim($url, '/') . '/health')
        );
    }

    private function testMinio(array $extra): array
    {
        $endpoint = $extra['endpoint'] ?? null;
        if (empty($endpoint)) {
            return ['status' => 'not_configured', 'latency_ms' => 0, 'detail' => 'No endpoint set'];
        }

        return $this->timedRequest(fn () => Http::timeout(5)
            ->get(rtrim($endpoint, '/') . '/minio/health/live')
        );
    }

    /**
     * Execute a request closure and measure latency.
     *
     * @return array{status: string, latency_ms: int, detail: string}
     */
    private function timedRequest(\Closure $request): array
    {
        try {
            $start = microtime(true);
            $response = $request();
            $latency = (int) ((microtime(true) - $start) * 1000);

            if ($response->successful()) {
                return [
                    'status' => 'ok',
                    'latency_ms' => $latency,
                    'detail' => "Connected ({$latency}ms)",
                ];
            }

            $errorBody = $response->json('error.message') ?? $response->body();

            // 401/403 means the key is invalid but the provider is reachable
            if (in_array($response->status(), [401, 403])) {
                return [
                    'status' => 'auth_error',
                    'latency_ms' => $latency,
                    'detail' => 'Invalid or expired API key',
                ];
            }

            return [
                'status' => 'error',
                'latency_ms' => $latency,
                'detail' => "HTTP {$response->status()}: " . str($errorBody)->limit(120),
            ];
        } catch (\Throwable $e) {
            return [
                'status' => 'error',
                'latency_ms' => 0,
                'detail' => str($e->getMessage())->limit(120)->toString(),
            ];
        }
    }
}
