<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * CheckSubscriptionLimit
 *
 * Middleware that enforces conversation/audio quotas based on user subscription tier.
 * Free users are limited to 30 conversations/month and 1 audio sample.
 *
 * Nega: Prevents free users from exceeding plan limits, protects revenue,
 * and ensures fair resource allocation across subscription tiers.
 */
class CheckSubscriptionLimit
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return $next($request);
        }

        $planLimits = $this->getPlanLimits($user);

        if ($this->isFreeTier($user)) {
            if (!$this->checkConversationLimit($user, $planLimits)) {
                return response()->json([
                    'error' => 'conversation_limit_exceeded',
                    'message' => $this->getLimitMessage($user),
                    'upgrade_url' => route('pricing'),
                    'current_count' => $user->conversations_this_month,
                    'limit' => $planLimits['conversations'],
                ], 403);
            }

            if ($request->is('api/audio-samples*') && $this->countAudioSamples($user) >= $planLimits['audio_samples']) {
                return response()->json([
                    'error' => 'audio_sample_limit_exceeded',
                    'message' => 'Free plan allows only ' . $planLimits['audio_samples'] . ' audio sample(s)',
                    'upgrade_url' => route('pricing'),
                    'current_count' => $this->countAudioSamples($user),
                    'limit' => $planLimits['audio_samples'],
                ], 403);
            }

            if ($request->is('api/personas*') && $this->countPersonas($user) >= $planLimits['personas']) {
                return response()->json([
                    'error' => 'persona_limit_exceeded',
                    'message' => 'Free plan allows only ' . $planLimits['personas'] . ' memorial persona(s)',
                    'upgrade_url' => route('pricing'),
                    'current_count' => $this->countPersonas($user),
                    'limit' => $planLimits['personas'],
                ], 403);
            }
        }

        return $next($request);
    }

    private function getPlanLimits(User $user): array
    {
        $freeLimits = config('voicra.pricing.free', []);

        return [
            'conversations' => $freeLimits['conversations_per_month'] ?? 30,
            'audio_samples' => $freeLimits['audio_samples'] ?? 1,
            'personas' => $freeLimits['personas'] ?? 1,
        ];
    }

    private function isFreeTier(User $user): bool
    {
        return $user->subscription_tier === 'free' && !$user->free_access;
    }

    private function checkConversationLimit(User $user, array $limits): bool
    {
        return $user->conversations_this_month < $limits['conversations'];
    }

    private function countAudioSamples(User $user): int
    {
        return $user->audioSamples()->count();
    }

    private function countPersonas(User $user): int
    {
        return $user->personas()->count();
    }

    private function getLimitMessage(User $user): string
    {
        $limit = config('voicra.pricing.free.conversations_per_month', 30);
        return "You've reached your {$limit} monthly conversation limit. Upgrade to Remembrance plan for unlimited conversations.";
    }
}