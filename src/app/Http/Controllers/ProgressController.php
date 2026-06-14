<?php

namespace App\Http\Controllers;

use App\Models\Persona;
use App\Services\VoiceCloneProgressTracker;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redis;

/**
 * Lightweight polling endpoints for the live voice pipeline UI.
 * Both endpoints are owner-scoped so a user can only read their own personas.
 */
class ProgressController extends Controller
{
    public function cloneProgress(string $personaId, VoiceCloneProgressTracker $tracker): JsonResponse
    {
        $persona = Persona::forUser(Auth::id())->findOrFail($personaId);

        $progress = $tracker->get($persona->id);

        return response()->json([
            'percent' => (int) ($progress['percent'] ?? 0),
            'label' => $progress['label'] ?? 'Preparing…',
            'eta_seconds' => $progress['eta_seconds'] ?? null,
            'voice_status' => $persona->voice_status,
        ]);
    }

    public function enhanceStatus(string $personaId): JsonResponse
    {
        $persona = Persona::forUser(Auth::id())->findOrFail($personaId);

        $status = Redis::get("voicra:enhance:{$persona->id}:status");

        return response()->json([
            'status' => $status ?: ($persona->voice_status === Persona::VOICE_READY ? 'done' : 'running'),
            'voice_status' => $persona->voice_status,
        ]);
    }
}
