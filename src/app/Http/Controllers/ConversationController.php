<?php

namespace App\Http\Controllers;

use App\Jobs\SynthesizeVoiceJob;
use App\Models\AuditLog;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Persona;
use App\Services\PersonaRAGService;
use App\Services\PlanLimitService;
use App\Services\SessionGuardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ConversationController extends Controller
{
    /**
     * POST /api/conversations — Start a new conversation
     */
    public function store(Request $request, SessionGuardService $sessionGuard, PlanLimitService $planLimitService): JsonResponse
    {
        $validated = $request->validate([
            'persona_id' => 'required|uuid|exists:personas,id',
        ]);

        $planLimitService->enforceConversationStart();

        $user = Auth::user();
        $persona = Persona::forUser($user->id)->ready()->findOrFail($validated['persona_id']);

        // Check session guard
        $guard = $sessionGuard->check($user);
        if ($guard['should_break']) {
            return response()->json([
                'error' => 'session_limit',
                'message' => $guard['message'],
                'type' => $guard['type'],
            ], 429);
        }

        // Check free tier conversation limit
        if ($user->subscription_tier === 'free' && !$user->isMemoryPlan()) {
            $limit = config('voicra.free_conversation_limit', 30);
            if ($user->conversations_this_month >= $limit) {
                return response()->json([
                    'error' => 'Monthly conversation limit reached. Upgrade to continue.',
                    'limit' => $limit,
                ], 403);
            }
        }

        $sessionNumber = Conversation::where('user_id', $user->id)
                ->where('persona_id', $persona->id)->count() + 1;

        $conversation = DB::transaction(function () use ($user, $persona, $sessionNumber) {
            $conversation = Conversation::create([
                'user_id' => $user->id,
                'persona_id' => $persona->id,
                'started_at' => now(),
                'session_number' => $sessionNumber,
            ]);

            $user->increment('monthly_conversation_count');
            $user->increment('conversations_this_month');

            return $conversation;
        });

        AuditLog::record('conversation_started', $user->id, $persona->id, $conversation->id);

        $response = ['conversation' => $conversation, 'grief_nudge' => null];
        if ($guard['type'] === 'grief_nudge') {
            $response['grief_nudge'] = [
                'message' => $guard['message'],
                'resources' => $sessionGuard->getGriefResources(),
            ];
        }

        return response()->json($response, 201);
    }

    /**
     * POST /api/conversations/{id}/messages — Send message and get response
     */
    public function sendMessage(
        Request $request,
        string $id,
        PersonaRAGService $ragService,
        SessionGuardService $sessionGuard,
        PlanLimitService $planLimitService
    ): JsonResponse {
        $validated = $request->validate([
            'content' => 'required|string|max:2000',
        ]);

        $user = Auth::user();
        $conversation = Conversation::where('user_id', $user->id)->findOrFail($id);
        $persona = $conversation->persona;

        // Record session time
        $sessionGuard->recordMinutes($user, 1);

        // Save user message
        $userMessage = ConversationMessage::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => $validated['content'],
        ]);

        // Build conversation history
        $history = $conversation->messages()
            ->orderBy('created_at')
            ->get()
            ->map(fn($m) => ['role' => $m->role, 'content' => $m->content])
            ->toArray();

        // Generate persona response via RAG
        $result = $ragService->generateResponse($persona, $validated['content'], $history);

        // Save persona response
        $personaMessage = ConversationMessage::create([
            'conversation_id' => $conversation->id,
            'role' => 'persona',
            'content' => $result['content'],
            'confidence_score' => $result['confidence_score'],
            'chunks_used' => $result['chunks_used'],
            'retrieved_chunk_ids' => $result['chunk_ids'],
        ]);

        // Dispatch voice synthesis if persona has a cloned voice
        if ($persona->hasVoice()) {
            try {
                $planLimitService->enforceVoiceReply();
                SynthesizeVoiceJob::dispatch($personaMessage, $persona->eleven_voice_id, $result['content']);
            } catch (\App\Exceptions\PlanLimitExceededException $e) {
                // Memory users receive only text responses
            }
        }

        // Update conversation message count
        $conversation->increment('message_count', 2);

        // Audit
        AuditLog::record('message_sent', $user->id, $persona->id, $conversation->id, [
            'confidence' => $result['confidence_score'],
            'chunks_used' => $result['chunks_used'],
        ]);

        return response()->json([
            'user_message' => $userMessage,
            'persona_message' => $personaMessage,
            'confidence' => [
                'score' => $result['confidence_score'],
                'level' => $personaMessage->getConfidenceLevel(),
                'color' => $personaMessage->getConfidenceColor(),
                'chunks_used' => $result['chunks_used'],
            ],
        ]);
    }

    /**
     * GET /api/conversations/{id}/audio/{messageId} — Get signed audio URL
     */
    public function audioUrl(string $conversationId, string $messageId): JsonResponse
    {
        $user = Auth::user();
        $conversation = Conversation::where('user_id', $user->id)->findOrFail($conversationId);
        $message = ConversationMessage::where('conversation_id', $conversation->id)->findOrFail($messageId);

        if (!$message->audio_path) {
            return response()->json(['error' => 'Audio not yet available'], 404);
        }

        // Return a proxy URL through our own app instead of exposing Minio
        $proxyUrl = url("/audio-stream/{$messageId}");

        return response()->json(['audio_url' => $proxyUrl]);
    }

    /**
     * Stream the actual audio bytes through Laravel as a proxy.
     * This avoids exposing internal Minio URLs to the browser.
     */
    public function audioStream(string $messageId)
    {
        $user = Auth::user();
        $message = ConversationMessage::findOrFail($messageId);

        // Verify the message belongs to the user's conversation
        $conversation = Conversation::where('id', $message->conversation_id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        if (!$message->audio_path) {
            abort(404, 'Audio not available');
        }

        $disk = Storage::disk('s3');
        if (!$disk->exists($message->audio_path)) {
            abort(404, 'Audio file not found');
        }

        $audioBytes = $disk->get($message->audio_path);
        $ext = pathinfo($message->audio_path, PATHINFO_EXTENSION);
        $mime = match($ext) {
            'wav' => 'audio/wav',
            'mp3' => 'audio/mpeg',
            'webm' => 'audio/webm',
            'ogg' => 'audio/ogg',
            default => 'application/octet-stream',
        };

        return response($audioBytes, 200, [
            'Content-Type' => $mime,
            'Content-Length' => strlen($audioBytes),
            'Accept-Ranges' => 'bytes',
            // Private, sensitive audio: never allow shared/proxy/browser caches
            // to retain a deceased loved one's synthesized voice.
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
