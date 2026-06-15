<?php

namespace App\Http\Controllers;

use App\Models\Persona;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Services\PersonaRAGService;
use App\Jobs\SynthesizeVoiceJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LiveCallController extends Controller
{
    public function start(Request $request)
    {
        $request->validate([
            'personaId' => 'required|string',
            'callSessionId' => 'required|string',
        ]);

        return response()->json(['status' => 'started']);
    }

    public function speechChunk(Request $request)
    {
        // For backwards compatibility / whisper routing if needed
        return response()->json(['status' => 'received']);
    }

    public function speechText(Request $request)
    {
        $request->validate([
            'callSessionId' => 'required|string',
            'personaId' => 'required|uuid',
            'transcript' => 'required|string|min:1|max:1000',
            'confidence' => 'nullable|numeric',
        ]);

        // Scope to the authenticated owner: prevents cross-tenant use of another
        // user's persona/cloned voice (IDOR) and avoids hangs on an invalid id.
        $persona = Persona::forUser(Auth::id())->findOrFail($request->personaId);
        $transcript = $request->transcript;
        $confidence = $request->confidence ?? 0.0;

        // Since this is a live call, we need a conversation. 
        // We'll either find an existing one for today or create a new one.
        $conversation = Conversation::firstOrCreate(
            ['user_id' => Auth::id(), 'persona_id' => $persona->id],
            ['status' => 'active', 'message_count' => 0]
        );

        $userMsg = ConversationMessage::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'message_type' => 'text',
            'content' => $transcript,
            'speech_recognition_confidence' => $confidence,
        ]);

        $history = ConversationMessage::where('conversation_id', $conversation->id)
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(fn($m) => [
                'role' => $m->role,
                'content' => $m->content,
            ])
            ->toArray();

        $ragService = app(PersonaRAGService::class);
        $result = $ragService->generateResponse($persona, $transcript, $history);

        $personaMsg = ConversationMessage::create([
            'conversation_id' => $conversation->id,
            'role' => 'persona',
            'content' => $result['content'],
            'confidence_score' => $result['confidence_score'],
            'chunks_used' => $result['chunks_used'],
            'retrieved_chunk_ids' => $result['chunk_ids'],
        ]);

        $conversation->increment('message_count', 2);

        // Record API usage for Web Speech API transcription
        DB::table('api_usage_logs')->insert([
            'user_id' => Auth::id(),
            'service' => 'webspeech',
            'operation' => 'browser_transcription',
            'estimated_cost_usd' => 0.000000,
            'created_at' => now(),
        ]);

        // Synthesize audio
        if ($persona->hasVoice()) {
            event(new \App\Events\CallStatusChanged(Auth::id(), $persona->id, 'GENERATING'));
            \App\Jobs\SynthesizeLiveCallAudioJob::dispatch(
                $result['content'],
                $persona->eleven_voice_id,
                $conversation->id,
                $persona->id,
                Auth::id()
            );
        } else {
            // Free tier fallback — no audio, return immediately to LISTENING.
            // (Removed blocking sleep(1): it held a PHP-FPM worker per request
            // and slowed every free-tier turn. The UI debounces state itself.)
            event(new \App\Events\CallStatusChanged(Auth::id(), $persona->id, 'LISTENING'));
        }

        return response()->json(['status' => 'processed']);
    }

    public function interrupted(Request $request)
    {
        return response()->json(['status' => 'interrupted']);
    }

    public function save(Request $request)
    {
        return response()->json(['status' => 'saved']);
    }
}
