<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * SessionGuardService
 *
 * Enforces healthy usage limits:
 * - 90 minutes max consecutive conversation
 * - Grief resource nudge every 10th session
 * - User-configurable daily time limits
 */
class SessionGuardService
{
    /**
     * Check if the user should take a break.
     *
     * @return array {should_break: bool, message: string|null, type: 'session_limit'|'grief_nudge'|null}
     */
    public function check(User $user): array
    {
        $maxMinutes = config('voicra.session.max_minutes', 90);
        $nudgeInterval = config('voicra.session.grief_nudge_interval', 10);

        // Reset daily counter if needed
        if ($user->last_session_reset_at === null || $user->last_session_reset_at->isYesterday() || $user->last_session_reset_at->lt(today())) {
            $user->update([
                'session_minutes_today' => 0,
                'last_session_reset_at' => now(),
            ]);
        }

        // Check 90-minute session limit
        if ($user->session_minutes_today >= $maxMinutes) {
            return [
                'should_break' => true,
                'type' => 'session_limit',
                'message' => "Take a break — grief needs rest too. You've been chatting for {$maxMinutes} minutes today. Come back whenever you're ready.",
            ];
        }

        // Check grief nudge (every Nth session)
        $sessionCount = $user->conversations_this_month;
        if ($sessionCount > 0 && $sessionCount % $nudgeInterval === 0) {
            return [
                'should_break' => false,
                'type' => 'grief_nudge',
                'message' => "Voicra works best alongside human support. Here are some grief resources that might help.",
            ];
        }

        return ['should_break' => false, 'type' => null, 'message' => null];
    }

    /**
     * Increment session time.
     */
    public function recordMinutes(User $user, int $minutes): void
    {
        $user->increment('session_minutes_today', $minutes);
    }

    /**
     * Get grief resource links.
     */
    public function getGriefResources(): array
    {
        return [
            ['name' => 'National Alliance for Grieving Children', 'url' => 'https://childrengrieve.org'],
            ['name' => 'GriefShare', 'url' => 'https://www.griefshare.org'],
            ['name' => 'The Compassionate Friends', 'url' => 'https://www.compassionatefriends.org'],
            ['name' => 'Crisis Text Line', 'url' => 'https://www.crisistextline.org', 'note' => 'Text HOME to 741741'],
            ['name' => 'National Suicide Prevention Lifeline', 'url' => 'tel:988', 'note' => 'Call or text 988'],
        ];
    }
}
