<?php

namespace App\Http\Middleware;

use App\Services\SessionGuardService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforce 90-minute session time limit for healthy usage.
 */
class SessionTimeGuard
{
    public function __construct(private SessionGuardService $sessionGuard)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user) return $next($request);

        $check = $this->sessionGuard->check($user);

        if ($check['should_break']) {
            if ($request->expectsJson()) {
                return response()->json([
                    'error' => 'session_limit',
                    'message' => $check['message'],
                ], 429);
            }

            // For web requests, redirect with message
            return redirect()->route('dashboard')
                ->with('session_limit', $check['message']);
        }

        return $next($request);
    }
}
