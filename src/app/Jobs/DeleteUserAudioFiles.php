<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use App\Models\Conversation;

class DeleteUserAudioFiles implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $userId;

    public function __construct(int $userId)
    {
        $this->userId = $userId;
    }

    public function handle(): void
    {
        $conversations = Conversation::where('user_id', $this->userId)->with('messages')->get();
        foreach ($conversations as $conversation) {
            foreach ($conversation->messages as $message) {
                if ($message->audio_url) {
                    $path = parse_url($message->audio_url, PHP_URL_PATH);
                    $path = ltrim($path, '/');
                    Storage::disk('s3')->delete($path);
                }
            }
        }
    }
}
