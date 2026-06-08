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
        if ($user->subscription_tier !== 'Free Memory' && $user->subscription_tier !== null) {
            try {
                Http::withToken(config('services.paddle.api_key'))
                    ->post(config('services.paddle.api_url') . '/subscriptions/cancel', [
                        'customer_id' => $user->id,
                    ]);
            } catch (\Exception $e) {
                Log::error('Failed to cancel Paddle subscription for user ' . $user->id . ': ' . $e->getMessage());
            }
        }

        DeleteUserAudioFiles::dispatch($user->id);

        $user->delete();

        Log::info('User account soft deleted: ' . $user->id);
    }
}
