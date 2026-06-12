<?php

namespace App\Actions;

use App\Models\User;
use App\Jobs\DeleteUserAudioFiles;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DeleteUserAccountAction
{
    public function execute(User $user): void
    {
        if ($user->hasActiveSubscription()) {
            try {
                $user->subscriptions()->active()->each(function ($subscription) {
                    $subscription->cancelNow();
                });
            } catch (\Exception $e) {
                Log::error('Failed to cancel Paddle subscription for user ' . $user->id . ': ' . $e->getMessage());
            }
        }

        DeleteUserAudioFiles::dispatch($user->id);

        $user->delete();

        Log::info('User account soft deleted: ' . $user->id);
    }
}
