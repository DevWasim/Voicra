<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Check subscription limits before allowing actions.
 */
class CheckSubscriptionLimit
{
    public function handle(Request $request, Closure $next, string $resource = 'conversation'): Response
    {
        $user = $request->user();
        if (!$user) return $next($request);

        $tier = $user->subscription_tier;

        if ($resource === 'conversation' && $tier === 'free') {
            $limit = config('voicra.free_conversation_limit', 30);
            if ($user->conversations_this_month >= $limit) {
                return response()->json([
                    'error' => 'Monthly conversation limit reached.',
                    'limit' => $limit,
                    'upgrade_url' => route('pricing'),
                ], 403);
            }
        }

        return $next($request);
    }
}
