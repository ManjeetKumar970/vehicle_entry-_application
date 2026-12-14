<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Apply user's selected locale (Hindi default, English optional).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale', config('app.locale', 'hi'));

        if (! in_array($locale, ['hi', 'en'], true)) {
            $locale = 'hi';
        }

        App::setLocale($locale);

        return $next($request);
    }
}
