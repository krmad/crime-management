<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale');
        $availableLocales = (array) config('app.available_locales', []);

        if (is_string($locale) && array_key_exists($locale, $availableLocales)) {
            App::setLocale($locale);
        }

        return $next($request);
    }
}
