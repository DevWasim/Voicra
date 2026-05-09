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
    private array $planLimits;

    public function __construct()
    {
        $this->planLimits = [
            'free' => [
                'conversations_per_month' => config('voicra.pricing.free.conversations_per_month', 30),
                'audio_samples' => config('voicra.pricing.free.audio_samples', 1),
                'personas' => config('voicra.pricing.free.personas', 1),
                'voice_responses' => false,
            ],
            'remembrance' => [
                'conversations_per_month' => null,
                'audio_samples' => 10,
                'personas' => 3,
                'voice_responses' => true,
            ],
            'eternal' => [
                'conversations_per_month' => null,
                'audio_samples' => null,
                'personas' => null,
                'voice_responses' => true,
            ],
        ];
    }

    public function canStartConversation(User $user): array
    {
        $tier = $user->subscription_tier ?? 'free';
        $limits = $this->planLimits[$tier] ?? $this->planLimits['free'];

        if ($limits['conversations_per_month'] === null) {
            return ['allowed' => true, 'reason' => null];
        }

        if ($user->conversations_this_month >= $limits['conversations_per_month']) {
            Log::info('SubscriptionQuotaService: Conversation blocked', [
                'user_id' => $user->id,
                'tier' => $tier,
                'current' => $user->conversations_this_month,
                'limit' => $limits['conversations_per_month'],
            ]);

            return [
                'allowed' => false,
                'reason' => 'monthly_limit_exceeded',
                'current' => $user->conversations_this_month,
                'limit' => $limits['conversations_per_month'],
                'upgrade_url' => route('pricing'),
            ];
        }

        return ['allowed' => true, 'reason' => null];
    }

    public function canUploadAudioSample(User $user): array
    {
        $tier = $user->subscription_tier ?? 'free';
        $limits = $this->planLimits[$tier] ?? $this->planLimits['free'];

        if ($limits['audio_samples'] === null) {
            return ['allowed' => true, 'reason' => null];
        }

        $currentCount = $user->audioSamples()->count();

        if ($currentCount >= $limits['audio_samples']) {
            return [
                'allowed' => false,
                'reason' => 'audio_limit_exceeded',
                'current' => $currentCount,
                'limit' => $limits['audio_samples'],
                'upgrade_url' => route('pricing'),
            ];
        }

        return ['allowed' => true, 'reason' => null];
    }

    public function canCreatePersona(User $user): array
    {
        $tier = $user->subscription_tier ?? 'free';
        $limits = $this->planLimits[$tier] ?? $this->planLimits['free'];

        if ($limits['personas'] === null) {
            return ['allowed' => true, 'reason' => null];
        }

        $currentCount = $user->personas()->count();

        if ($currentCount >= $limits['personas']) {
            return [
                'allowed' => false,
                'reason' => 'persona_limit_exceeded',
                'current' => $currentCount,
                'limit' => $limits['personas'],
                'upgrade_url' => route('pricing'),
            ];
        }

        return ['allowed' => true, 'reason' => null];
    }

    public function canUseVoiceResponses(User $user): bool
    {
        $tier = $user->subscription_tier ?? 'free';
        $limits = $this->planLimits[$tier] ?? $this->planLimits['free'];

        return $limits['voice_responses'];
    }

    public function getRemainingConversations(User $user): ?int
    {
        $tier = $user->subscription_tier ?? 'free';
        $limits = $this->planLimits[$tier] ?? $this->planLimits['free'];

        if ($limits['conversations_per_month'] === null) {
            return null;
        }

        return max(0, $limits['conversations_per_month'] - $user->conversations_this_month);
    }

    public function resetMonthlyCounters(User $user): void
    {
        $user->update(['conversations_this_month' => 0]);
    }
}