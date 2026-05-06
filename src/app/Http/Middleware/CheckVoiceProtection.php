<?php

namespace App\Http\Middleware;

use App\Models\AudioSample;
use App\Services\CelebrityVoiceProtectionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckVoiceProtection
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$this->shouldCheck($request)) {
            return $next($request);
        }

        $audioSampleId = $request->route('audioSample')
            ?? $request->input('audio_sample_id')
            ?? $request->input('id');

        if (!$audioSampleId) {
            return $next($request);
        }

        $audioSample = AudioSample::find($audioSampleId);

        if (!$audioSample) {
            return $next($request);
        }

        if ($audioSample->status !== 'transcribed') {
            return $next($request);
        }

        $protectionService = app(CelebrityVoiceProtectionService::class);
        $result = $protectionService->checkProtection($audioSample);

        if ($result->isBlocked()) {
            $audioSample->update([
                'status' => 'flagged',
                'error_message' => "Protected celebrity voice detected: {$result->getMatchedCelebrity()}",
            ]);

            \Illuminate\Support\Facades\Log::warning('VoiceProtection: Audio flagged', [
                'audio_sample_id' => $audioSample->id,
                'celebrity' => $result->getMatchedCelebrity(),
                'method' => $result->getDetectionMethod(),
            ]);

            return response()->json([
                'error' => 'voice_protected',
                'message' => 'This audio has been flagged for review. It may contain a protected celebrity voice.',
                'details' => $result->toArray(),
            ], 403);
        }

        return $next($request);
    }

    private function shouldCheck(Request $request): bool
    {
        if (!config('voicra.protection.enabled', true)) {
            return false;
        }

        $protectedRoutes = [
            'api.audio.process',
            'api.voice.clone',
            'api.persona.create',
        ];

        $routeName = $request->route()->getName();

        return in_array($routeName, $protectedRoutes);
    }
}