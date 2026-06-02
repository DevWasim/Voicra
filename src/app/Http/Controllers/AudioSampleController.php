<?php

namespace App\Http\Controllers;

use App\Jobs\TranscribeAudioJob;
use App\Models\AudioSample;
use App\Models\Persona;
use App\Services\PlanLimitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AudioSampleController extends Controller
{
    /**
     * POST /api/personas/{id}/audio-samples — Upload audio for voice cloning
     */
    public function store(Request $request, string $id, PlanLimitService $planLimitService): JsonResponse
    {
        $persona = Persona::forUser(Auth::id())->findOrFail($id);

        $request->validate([
            'audio' => 'required|file|max:512000|mimes:mp3,m4a,wav,ogg,opus,webm,mp4',
        ]);

        $file = $request->file('audio');
        $fileSize = $file->getSize();

        $planLimitService->enforceVoiceUpload($fileSize);

        // Check audio sample limit
        $user = Auth::user();
        $limits = ['free' => 1, 'remembrance' => 10, 'eternal' => PHP_INT_MAX];
        $currentCount = $persona->audioSamples()->count();
        $maxAllowed = $limits[$user->subscription_tier] ?? 1;

        if ($currentCount >= $maxAllowed && !$user->isMemoryPlan()) {
            return response()->json([
                'error' => 'Audio sample limit reached for your plan.',
                'limit' => $maxAllowed,
            ], 403);
        }

        $path = $file->store("personas/{$persona->id}/audio", 's3');

        $sample = DB::transaction(function () use ($persona, $file, $path, $user, $fileSize) {
            $sample = AudioSample::create([
                'persona_id' => $persona->id,
                'original_filename' => $file->getClientOriginalName(),
                'storage_path' => $path,
                'status' => 'pending',
                'file_size_bytes' => $fileSize,
            ]);

            $user->increment('voice_storage_used_bytes', $fileSize);

            return $sample;
        });

        // Dispatch transcription job
        TranscribeAudioJob::dispatch($sample);

        return response()->json($sample, 201);
    }
}
