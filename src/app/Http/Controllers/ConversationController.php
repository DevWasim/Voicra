<?php

namespace App\Http\Controllers;

use App\Jobs\SynthesizeVoiceJob;
use App\Models\AuditLog;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Persona;
use App\Services\PersonaRAGService;
use App\Services\SessionGuardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ConversationController extends Controller
{
    /**
     * POST /api/conversations — Start a new conversation
     */
    public function store(Request $request, SessionGuardService $sessionGuard): JsonResponse
    {
        $validated = $request->validate([
            'persona_id' => 'required|uuid|exists:personas,id',
        ]);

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
        if ($user->subscription_tier === 'free') {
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

        $conversation = Conversation::create([
            'user_id' => $user->id,
            'persona_id' => $persona->id,
            'started_at' => now(),
            'session_number' => $sessionNumber,
        ]);

        $user->increment('conversations_this_month');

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
        SessionGuardService $sessionGuard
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

        // Dispatch voice synthesis if persona has voice and user has access
        if ($persona->hasVoice() && $user->subscription_tier !== 'free') {
            SynthesizeVoiceJob::dispatch($personaMessage, $persona->eleven_voice_id, $result['content']);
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
    public function audioUrl(string $id, string $messageId): JsonResponse
    {
        $user = Auth::user();
        $conversation = Conversation::where('user_id', $user->id)->findOrFail($id);
        $message = ConversationMessage::where('conversation_id', $conversation->id)->findOrFail($messageId);

        if (!$message->audio_path) {
            return response()->json(['error' => 'Audio not yet available'], 404);
        }

        $url = Storage::disk('s3')->temporaryUrl($message->audio_path, now()->addMinutes(30));

        return response()->json(['audio_url' => $url]);
    }
}
