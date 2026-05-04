<?php

namespace App\Http\Controllers;

use App\Jobs\CloneVoiceJob;
use App\Jobs\GeneratePersonalitySummaryJob;
use App\Models\AuditLog;
use App\Models\ConsentVerification;
use App\Models\Persona;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OnboardingController extends Controller
{
    /**
     * POST /api/personas/{id}/consent — Step 4: Submit consent verification
     */
    public function submitConsent(Request $request, string $id): JsonResponse
    {
        $persona = Persona::forUser(Auth::id())->findOrFail($id);

        $validated = $request->validate([
            'deceased_first_name' => 'required|string|max:100',
            'next_of_kin_confirmed' => 'required|accepted',
            'ai_understanding_confirmed' => 'required|accepted',
            'accuracy_disclaimer_confirmed' => 'required|accepted',
            'ethics_policy_confirmed' => 'required|accepted',
        ]);

        // Verify intentionality — first name must match
        $expectedName = strtolower(explode(' ', $persona->name)[0]);
        if (strtolower(trim($validated['deceased_first_name'])) !== $expectedName) {
            return response()->json([
                'error' => "The first name you entered doesn't match. Please enter {$persona->name}'s first name.",
            ], 422);
        }

        ConsentVerification::create([
            'user_id' => Auth::id(),
            'persona_id' => $persona->id,
            'deceased_first_name' => $validated['deceased_first_name'],
            'next_of_kin_confirmed' => true,
            'ai_understanding_confirmed' => true,
            'accuracy_disclaimer_confirmed' => true,
            'ethics_policy_confirmed' => true,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'verified_at' => now(),
        ]);

        $persona->update([
            'consent_verified' => true,
            'consent_verified_at' => now(),
        ]);

        AuditLog::record('consent_verified', Auth::id(), $persona->id);

        return response()->json(['message' => 'Consent verified successfully']);
    }

    /**
     * POST /api/personas/{id}/build — Step 5: Kick off building process
     */
    public function startBuild(string $id): JsonResponse
    {
        $persona = Persona::forUser(Auth::id())->findOrFail($id);

        if (!$persona->hasConsent()) {
            return response()->json(['error' => 'Consent verification required'], 403);
        }

        $persona->update(['status' => 'processing']);

        // Dispatch voice cloning if audio samples exist
        if ($persona->audioSamples()->where('status', 'transcribed')->exists()) {
            CloneVoiceJob::dispatch($persona);
        }

        // Dispatch personality summary generation
        if ($persona->memoryChunks()->exists()) {
            GeneratePersonalitySummaryJob::dispatch($persona);
        }

        return response()->json(['message' => 'Building memorial...', 'status' => 'processing']);
    }

    /**
     * POST /api/personas/{id}/finalize — Mark persona as ready
     */
    public function finalize(string $id): JsonResponse
    {
        $persona = Persona::forUser(Auth::id())->findOrFail($id);

        // Check readiness requirements
        $hasMemories = $persona->memoryChunks()->exists();
        $hasPersonality = !empty($persona->personality_summary);
        $hasConsent = $persona->hasConsent();

        if ($hasMemories && $hasPersonality && $hasConsent) {
            $persona->update(['status' => 'ready']);
            AuditLog::record('persona_ready', Auth::id(), $persona->id);
            return response()->json(['status' => 'ready']);
        }

        return response()->json([
            'status' => 'incomplete',
            'memories' => $hasMemories,
            'personality' => $hasPersonality,
            'consent' => $hasConsent,
        ], 422);
    }
}
