<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * EnforceSubscriptionExpiry
 *
 * Daily scheduled command that scans for subscriptions past their
 * subscription_ends_at date (plus configurable grace period) and
 * downgrades users to the free tier, revoking premium access.
 *
 * Grace period is configured via VOICRA_PADDLE_GRACE_PERIOD_DAYS (default 3).
 * Every transition is logged with before/after values to the 'paddle' channel.
 */
class EnforceSubscriptionExpiry extends Command
{
    protected $signature = 'voicra:enforce-subscription-expiry
                            {--dry-run : Log transitions without making changes}';

    protected $description = 'Downgrade expired/past-due subscriptions to free tier after grace period';

    public function handle(): int
    {
        $gracePeriodDays = config('voicra.paddle.grace_period_days', 3);
        $cutoff = now()->subDays($gracePeriodDays);
        $isDryRun = $this->option('dry-run');

        $this->info("Scanning for expired subscriptions (grace period: {$gracePeriodDays} days, cutoff: {$cutoff})");

        if ($isDryRun) {
            $this->warn('DRY RUN — no changes will be made');
        }

        // Find users with expired or failed subscriptions past grace period
        $users = User::where(function ($query) use ($cutoff) {
            // Subscriptions that have ended past the grace period
            $query->whereNotNull('subscription_ends_at')
                  ->where('subscription_ends_at', '<', $cutoff)
                  ->whereIn('subscription_status', ['canceled', 'past_due', 'paused']);
        })
        ->where('subscription_tier', '!=', 'free')
        ->whereNotNull('subscription_tier')
        ->get();

        $downgraded = 0;

        foreach ($users as $user) {
            $before = [
                'subscription_tier' => $user->subscription_tier,
                'subscription_status' => $user->subscription_status,
                'current_plan_id' => $user->current_plan_id,
                'subscription_ends_at' => $user->subscription_ends_at?->toISOString(),
            ];

            if (!$isDryRun) {
                $user->update([
                    'subscription_tier' => 'free',
                    'subscription_status' => 'expired',
                    'current_plan_id' => null,
                ]);
            }

            $after = [
                'subscription_tier' => 'free',
                'subscription_status' => 'expired',
                'current_plan_id' => null,
            ];

            Log::channel('paddle')->info('Subscription expired — user downgraded to free tier', [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'grace_period_days' => $gracePeriodDays,
                'before' => $before,
                'after' => $after,
                'dry_run' => $isDryRun,
            ]);

            $this->line("  → User #{$user->id} ({$user->email}): {$before['subscription_tier']} → free");
            $downgraded++;
        }

        $verb = $isDryRun ? 'Would downgrade' : 'Downgraded';
        $this->info("{$verb} {$downgraded} user(s) to free tier.");

        Log::channel('paddle')->info('EnforceSubscriptionExpiry completed', [
            'scanned' => $users->count(),
            'downgraded' => $downgraded,
            'grace_period_days' => $gracePeriodDays,
            'dry_run' => $isDryRun,
        ]);

        return self::SUCCESS;
    }
}
