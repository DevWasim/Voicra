<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * SubscriptionQuotaService
 *
 * Checks and enforces subscription quotas for all plan tiers.
 * Centralized quota logic for consistency across the application.
 *
 * Nega: Single source of truth for quota enforcement ensures consistent
 * behavior across API, middleware, and UI components.
 */
class SubscriptionQuotaService
{
    /**
     * Limits are read from the user's assigned Plan / PlanFeature rows
     * (via User::getFeatureLimit), so they always match the plans defined
     * in the database and the admin panel. A null limit means unlimited.
     */
    public function canStartConversation(User $user): array
    {
        $limit = $user->getFeatureLimit('max_conversations_per_month');

        if ($limit === null) {
            return ['allowed' => true, 'reason' => null];
        }

        if ($user->conversations_this_month >= $limit) {
            Log::info('SubscriptionQuotaService: Conversation blocked', [
                'user_id' => $user->id,
                'tier' => $user->subscription_tier,
                'current' => $user->conversations_this_month,
                'limit' => $limit,
            ]);

            return [
                'allowed' => false,
                'reason' => 'monthly_limit_exceeded',
                'current' => $user->conversations_this_month,
                'limit' => $limit,
                'upgrade_url' => route('pricing'),
            ];
        }

        return ['allowed' => true, 'reason' => null];
    }

    public function canUploadAudioSample(User $user): array
    {
        // Voice cloning gate first: free plans cannot clone voices at all.
        if (!$user->canCloneVoice()) {
            return [
                'allowed' => false,
                'reason' => 'voice_cloning_not_available',
                'current' => 0,
                'limit' => 0,
                'upgrade_url' => route('pricing'),
            ];
        }

        $limit = $user->getFeatureLimit('max_audio_samples');

        if ($limit === null) {
            return ['allowed' => true, 'reason' => null];
        }

        $currentCount = $user->audioSamples()->count();

        if ($currentCount >= $limit) {
            return [
                'allowed' => false,
                'reason' => 'audio_limit_exceeded',
                'current' => $currentCount,
                'limit' => $limit,
                'upgrade_url' => route('pricing'),
            ];
        }

        return ['allowed' => true, 'reason' => null];
    }

    public function canCreatePersona(User $user): array
    {
        $limit = $user->getFeatureLimit('max_personas');

        if ($limit === null) {
            return ['allowed' => true, 'reason' => null];
        }

        $currentCount = $user->personas()->count();

        if ($currentCount >= $limit) {
            return [
                'allowed' => false,
                'reason' => 'persona_limit_exceeded',
                'current' => $currentCount,
                'limit' => $limit,
                'upgrade_url' => route('pricing'),
            ];
        }

        return ['allowed' => true, 'reason' => null];
    }

    public function canUseVoiceResponses(User $user): bool
    {
        return $user->canCloneVoice();
    }

    public function getRemainingConversations(User $user): ?int
    {
        $limit = $user->getFeatureLimit('max_conversations_per_month');

        if ($limit === null) {
            return null;
        }

        return max(0, $limit - $user->conversations_this_month);
    }

    public function resetMonthlyCounters(User $user): void
    {
        $user->update(['conversations_this_month' => 0]);
    }
}