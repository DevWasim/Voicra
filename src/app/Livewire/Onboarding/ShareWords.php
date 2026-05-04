<?php

namespace App\Livewire\Onboarding;

use App\Jobs\GenerateEmbeddingsJob;
use App\Models\Persona;
use App\Services\MessengerParserService;
use App\Services\WhatsAppParserService;
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Auth;

/**
 * Step 3: Share Their Words — WhatsApp, Messenger, and manual memories.
 */
class ShareWords extends Component
{
    use WithFileUploads;

    public Persona $persona;
    public $whatsappFile = null;
    public $messengerFile = null;
    public string $manualMemories = '';
    public ?string $importStatus = null;
    public ?string $importError = null;
    public int $chunksCreated = 0;

    public function mount(string $personaId): void
    {
        $this->persona = Persona::forUser(Auth::id())->findOrFail($personaId);
    }

    public function uploadWhatsApp(WhatsAppParserService $parser): void
    {
        $this->validate(['whatsappFile' => 'required|file|max:102400']);

        try {
            $content = file_get_contents($this->whatsappFile->getRealPath());
            $ext = strtolower($this->whatsappFile->getClientOriginalExtension());

            $chunks = $ext === 'json'
                ? $parser->parseJsonExport($content, $this->persona)
                : $parser->parseTxtExport($content, $this->persona);

            if ($chunks->isEmpty()) {
                $this->importError = "No messages found from {$this->persona->name}. Check the name or phone number.";
                return;
            }

            GenerateEmbeddingsJob::dispatch($this->persona, $chunks->toArray(), 'whatsapp');
            $this->chunksCreated += $chunks->count();
            $this->importStatus = "WhatsApp: {$chunks->count()} memory chunks created";
            $this->importError = null;
        } catch (\Exception $e) {
            $this->importError = "Error parsing file: {$e->getMessage()}";
        }

        $this->whatsappFile = null;
    }

    public function uploadMessenger(MessengerParserService $parser): void
    {
        $this->validate(['messengerFile' => 'required|file|max:102400|mimes:json']);

        try {
            $content = file_get_contents($this->messengerFile->getRealPath());
            $chunks = $parser->parse($content, $this->persona);

            if ($chunks->isEmpty()) {
                $this->importError = "No Messenger messages found from {$this->persona->name}.";
                return;
            }

            GenerateEmbeddingsJob::dispatch($this->persona, $chunks->toArray(), 'messenger');
            $this->chunksCreated += $chunks->count();
            $this->importStatus = "Messenger: {$chunks->count()} memory chunks created";
            $this->importError = null;
        } catch (\Exception $e) {
            $this->importError = "Error parsing file: {$e->getMessage()}";
        }

        $this->messengerFile = null;
    }

    public function saveManualMemories(): void
    {
        $this->validate(['manualMemories' => 'required|string|min:10']);

        $words = preg_split('/\s+/', $this->manualMemories);
        $chunkSize = config('voicra.chunking.size', 500);
        $overlap = config('voicra.chunking.overlap', 50);
        $chunks = [];
        $pos = 0;

        while ($pos < count($words)) {
            $end = min($pos + $chunkSize, count($words));
            $chunkWords = array_slice($words, $pos, $end - $pos);
            $chunks[] = [
                'raw_text' => implode(' ', $chunkWords),
                'token_count' => count($chunkWords),
                'metadata' => ['platform' => 'manual', 'context_tags' => ['manual_memory']],
            ];
            $pos += ($chunkSize - $overlap);
        }

        GenerateEmbeddingsJob::dispatch($this->persona, $chunks, 'manual');
        $this->chunksCreated += count($chunks);
        $this->importStatus = "Manual memories saved: " . count($chunks) . " chunks";
        $this->manualMemories = '';
    }

    public function next(): void
    {
        $this->redirect(route('onboarding.consent', ['personaId' => $this->persona->id]));
    }

    public function render()
    {
        return view('livewire.onboarding.share-words')->layout('components.layouts.app');
    }
}
