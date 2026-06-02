<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class ResetMonthlyConversationsCommand extends Command
{
    protected $signature = 'voicra:reset-monthly-conversations';
    protected $description = 'Reset monthly conversation count for Memory plan users';

    public function handle(): void
    {
        $threshold = Carbon::now()->subDays(30);

        $updatedCount = User::where('plan', 'memory')
            ->where(function ($query) use ($threshold) {
                $query->whereNull('monthly_conversations_reset_at')
                      ->orWhere('monthly_conversations_reset_at', '<', $threshold);
            })
            ->update([
                'monthly_conversation_count' => 0,
                'monthly_conversations_reset_at' => Carbon::now(),
            ]);

        $this->info("Successfully reset monthly conversations for {$updatedCount} memory plan users.");
    }
}
