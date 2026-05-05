<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    private const SUPPORTED = ['en', 'uz'];
    private const DEFAULT = 'en';

    public function handle(Request $request, Closure $next): Response
    {
        // Priority: ?lang= query > session > cookie > default
        $locale = $request->query('lang')
            ?? $request->session()->get('locale')
            ?? $request->cookie('locale')
            ?? self::DEFAULT;

        if (! in_array($locale, self::SUPPORTED, true)) {
            $locale = self::DEFAULT;
        }

        // Persist if it came from query
        if ($request->query('lang') && in_array($request->query('lang'), self::SUPPORTED, true)) {
            $request->session()->put('locale', $locale);
            cookie()->queue('locale', $locale, 60 * 24 * 365);
        }

        App::setLocale($locale);

        return $next($request);
    }
}
