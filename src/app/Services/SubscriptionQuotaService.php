<?php

namespace App\Services;

use App\Models\Plan;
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
     * Hard fallbacks per tier, used only when the matching Plan row or a
     * specific PlanFeature is not present in the database. null = unlimited.
     */
    private const FALLBACKS = [
        'free'        => ['conversations' => 30,   'audio' => 1,    'personas' => 1,    'voice' => false],
        'remembrance' => ['conversations' => null, 'audio' => 10,   'personas' => 3,    'voice' => true],
        'eternal'     => ['conversations' => null, 'audio' => null, 'personas' => null, 'voice' => true],
    ];

    /**
     * Resolve a numeric limit for the user, preferring real Plan/PlanFeature
     * data (resolved by the tier slug) and falling back to the per-tier
     * constants above. Returns null for unlimited.
     */
    private function limit(User $user, string $featureKey, string $fallbackKey): ?int
    {
        $tier = $user->subscription_tier ?: 'free';
        $plan = Plan::where('slug', $tier)->first();

        if ($plan) {
            if ($featureKey === 'max_personas' && $plan->max_personas !== null) {
                return $plan->max_personas;
            }
            $raw = $plan->features()
                ->where('feature_key', $featureKey)
                ->where('is_active', true)
                ->value('feature_value');

            if ($raw !== null) {
                if ($raw === '' || strtolower((string) $raw) === 'unlimited') {
                    return null;
                }
                if (is_numeric($raw)) {
                    return (int) $raw;
                }
            }
        }

        $fallbacks = self::FALLBACKS[$tier] ?? self::FALLBACKS['free'];
        return $fallbacks[$fallbackKey];
    }

    private function voiceEnabled(User $user): bool
    {
        $tier = $user->subscription_tier ?: 'free';
        $plan = Plan::where('slug', $tier)->first();

        if ($plan) {
            $raw = $plan->features()
                ->where('feature_key', 'voice_cloning_enabled')
                ->where('is_active', true)
                ->value('feature_value');
            if ($raw !== null) {
                return filter_var($raw, FILTER_VALIDATE_BOOLEAN);
            }
        }

        $fallbacks = self::FALLBACKS[$tier] ?? self::FALLBACKS['free'];
        return (bool) $fallbacks['voice'];
    }

    public function canStartConversation(User $user): array
    {
        $limit = $this->limit($user, 'max_conversations_per_month', 'conversations');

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
        $limit = $this->limit($user, 'max_audio_samples', 'audio');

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
        $limit = $this->limit($user, 'max_personas', 'personas');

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
        return $this->voiceEnabled($user);
    }

    public function getRemainingConversations(User $user): ?int
    {
        $limit = $this->limit($user, 'max_conversations_per_month', 'conversations');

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