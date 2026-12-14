<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForcePasswordChange
{
    /**
     * Redirect users with must_change_password=true to update their password before proceeding.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            $user &&
            $user->must_change_password &&
            ! $request->routeIs('password.force.*', 'logout', 'locale.switch')
        ) {
            return redirect()->route('password.force.edit')
                ->with('warning', __('app.must_change_password_notice'));
        }

        return $next($request);
    }
}
