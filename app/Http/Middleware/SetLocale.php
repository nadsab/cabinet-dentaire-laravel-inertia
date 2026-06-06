<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

class SetLocale
{
    private const SUPPORTED_LOCALES = ['fr', 'en', 'ar'];

    public function handle(Request $request, Closure $next)
    {
        App::setLocale($this->resolveLocale($request));

        return $next($request);
    }

    private function resolveLocale(Request $request): string
    {
        $rawLocale = $request->query('lang')
            ?: $request->cookie('cabinet-language')
            ?: $request->header('X-App-Language')
            ?: config('app.locale', 'fr');

        $candidate = strtolower(substr(trim(explode(',', $rawLocale)[0]), 0, 2));

        return in_array($candidate, self::SUPPORTED_LOCALES, true) ? $candidate : 'fr';
    }
}
