<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class LogPremiumStatus
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->is('onboarding/create') || $request->is('livewire/update')) {
            if (Auth::check()) {
                Log::info('User accessing page', [
                    'id' => Auth::id(),
                    'name' => Auth::user()->name,
                    'isPremium' => Auth::user()->isPremium(),
                    'plan' => Auth::user()->plan,
                    'subscription_tier' => Auth::user()->subscription_tier,
                    'is_future' => Auth::user()->free_access_expires_at ? Auth::user()->free_access_expires_at->isFuture() : null
                ]);
            }
        }
        return $next($request);
    }
}
