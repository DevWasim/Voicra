<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateEmbeddingsJob;
use App\Models\Persona;
use App\Services\MessengerParserService;
use App\Services\WhatsAppParserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatExportController extends Controller
{
    /**
     * POST /api/personas/{id}/chat-exports — Upload WhatsApp/Messenger exports
     */
    public function store(
        Request $request,
        string $id,
        WhatsAppParserService $whatsAppParser,
        MessengerParserService $messengerParser
    ): JsonResponse {
        $persona = Persona::forUser(Auth::id())->findOrFail($id);

        $request->validate([
            'file' => 'required|file|max:102400',
            'type' => 'required|in:whatsapp,messenger',
        ]);

        $file = $request->file('file');
        $content = file_get_contents($file->getRealPath());
        $extension = strtolower($file->getClientOriginalExtension());

        $chunks = collect();

        if ($request->type === 'whatsapp') {
            if ($extension === 'json') {
                $chunks = $whatsAppParser->parseJsonExport($content, $persona);
            } else {
                // .txt format
                $chunks = $whatsAppParser->parseTxtExport($content, $persona);
            }
            $sourceType = 'whatsapp';
        } else {
            // Messenger JSON
            $chunks = $messengerParser->parse($content, $persona);
            $sourceType = 'messenger';
        }

        if ($chunks->isEmpty()) {
            return response()->json([
                'error' => "No messages found from {$persona->name}. Check that the deceased person's name or phone number matches what you entered.",
                'hint' => 'The system filters messages to only include those from the deceased person.',
            ], 422);
        }

        // Store file in Minio for reference
        $file->store("personas/{$persona->id}/exports", 's3');

        // Dispatch embedding job
        GenerateEmbeddingsJob::dispatch($persona, $chunks->toArray(), $sourceType);

        return response()->json([
            'message' => 'Chat export processed successfully',
            'chunks_created' => $chunks->count(),
            'source_type' => $sourceType,
        ]);
    }
}
