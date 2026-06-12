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

        if (!$user->isPremium() && !$user->free_access) {
            $convLimit = $user->getFeatureLimit('max_conversations_per_month') ?? 30;
            if ($user->conversations_this_month >= $convLimit) {
                return response()->json([
                    'error' => 'conversation_limit_exceeded',
                    'message' => "You've reached your {$convLimit} monthly conversation limit. Upgrade to unlock more.",
                    'upgrade_url' => route('pricing'),
                    'current_count' => $user->conversations_this_month,
                    'limit' => $convLimit,
                ], 403);
            }

            if ($request->is('api/personas*')) {
                $personaLimit = $user->getFeatureLimit('max_personas') ?? 1;
                if ($user->personas()->count() >= $personaLimit) {
                    return response()->json([
                        'error' => 'persona_limit_exceeded',
                        'message' => "Free plan allows only {$personaLimit} memorial persona(s)",
                        'upgrade_url' => route('pricing'),
                        'current_count' => $user->personas()->count(),
                        'limit' => $personaLimit,
                    ], 403);
                }
            }
        }

        return $next($request);
    }
}