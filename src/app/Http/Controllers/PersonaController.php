<?php

namespace App\Http\Controllers;

use App\Jobs\DeletePersonaJob;
use App\Jobs\GenerateEmbeddingsJob;
use App\Models\AuditLog;
use App\Models\Persona;
use App\Services\PlanLimitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class PersonaController extends Controller
{
    /**
     * POST /api/personas — Create a new persona (Step 1 of onboarding)
     */
    public function store(Request $request, PlanLimitService $planLimitService): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'relationship' => 'required|in:child,parent,sibling,spouse,friend,grandparent',
            'date_of_birth' => 'nullable|date',
            'date_of_death' => 'nullable|date',
            'deceased_phone' => 'nullable|string|max:50',
            'deceased_display_name' => 'nullable|string|max:255',
            'profile_photo' => 'nullable|image|max:10240',
        ]);

        $planLimitService->enforcePersonaCreation();

        // Check persona limit based on subscription
        $user = Auth::user();
        $limits = ['free' => 1, 'remembrance' => 3, 'eternal' => PHP_INT_MAX];
        $currentCount = $user->personas()->count();
        $maxAllowed = $limits[$user->subscription_tier] ?? 1;

        if ($currentCount >= $maxAllowed && !$user->isMemoryPlan()) {
            return response()->json([
                'error' => 'Persona limit reached for your plan.',
                'current' => $currentCount,
                'limit' => $maxAllowed,
            ], 403);
        }

        // Handle profile photo upload to Minio
        $photoPath = null;
        if ($request->hasFile('profile_photo')) {
            $photoPath = $request->file('profile_photo')->store(
                "personas/photos",
                's3'
            );
        }

        $persona = Persona::create([
            ...$validated,
            'user_id' => $user->id,
            'profile_photo_path' => $photoPath,
            'status' => 'draft',
        ]);

        AuditLog::record('persona_created', $user->id, $persona->id);

        return response()->json($persona, 201);
    }

    /**
     * POST /api/personas/{id}/manual-memories — Store manual text memories
     */
    public function storeManualMemories(Request $request, string $id): JsonResponse
    {
        $persona = Persona::forUser(Auth::id())->findOrFail($id);

        $validated = $request->validate([
            'memories' => 'required|string|min:10',
        ]);

        // Chunk the manual text
        $words = preg_split('/\s+/', $validated['memories']);
        $chunkSize = config('voicra.chunking.size', 500);
        $chunkOverlap = config('voicra.chunking.overlap', 50);
        $chunks = [];
        $pos = 0;
        $total = count($words);

        while ($pos < $total) {
            $end = min($pos + $chunkSize, $total);
            $chunkWords = array_slice($words, $pos, $end - $pos);
            $chunks[] = [
                'raw_text' => implode(' ', $chunkWords),
                'token_count' => count($chunkWords),
                'metadata' => [
                    'platform' => 'manual',
                    'context_tags' => ['manual_memory'],
                    'submitted_by' => Auth::user()->name,
                ],
            ];
            $pos += ($chunkSize - $chunkOverlap);
        }

        GenerateEmbeddingsJob::dispatch($persona, $chunks, 'manual');

        return response()->json(['message' => 'Memories queued for processing', 'chunks' => count($chunks)]);
    }

    /**
     * GET /api/personas/{id}/status — Onboarding progress polling
     */
    public function status(string $id): JsonResponse
    {
        $persona = Persona::forUser(Auth::id())->findOrFail($id);

        $audioSamples = $persona->audioSamples;
        $totalAudio = $audioSamples->count();
        $transcribed = $audioSamples->where('status', 'transcribed')->count();
        $cloned = $audioSamples->where('status', 'cloned')->count();
        $memoryChunks = $persona->memoryChunks()->count();

        return response()->json([
            'persona_id' => $persona->id,
            'status' => $persona->status,
            'voice_cloning' => [
                'status' => $persona->eleven_voice_id ? 'complete' : ($cloned > 0 ? 'cloning' : 'pending'),
                'voice_id' => $persona->eleven_voice_id,
            ],
            'memory_processing' => [
                'status' => $memoryChunks > 0 ? 'complete' : 'processing',
                'chunks_stored' => $memoryChunks,
            ],
            'audio_transcription' => [
                'total' => $totalAudio,
                'transcribed' => $transcribed,
                'status' => $totalAudio > 0 && $transcribed === $totalAudio ? 'complete' : 'processing',
            ],
            'personality_analysis' => [
                'status' => $persona->personality_summary ? 'complete' : 'pending',
            ],
            'consent_verified' => $persona->consent_verified,
            'ready' => $persona->isReady(),
        ]);
    }

    /**
     * DELETE /api/personas/{id} — Full GDPR-compliant deletion
     */
    public function destroy(string $id): JsonResponse
    {
        $persona = Persona::forUser(Auth::id())->findOrFail($id);

        DeletePersonaJob::dispatch(
            $persona->id,
            $persona->eleven_voice_id,
            Auth::id()
        );

        // Soft delete immediately for UX
        $persona->delete();

        return response()->json(['message' => 'Persona deletion initiated. All data will be permanently removed.']);
    }
}
