<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Prevent deactivated users or users of deactivated companies from continuing a session.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $companyBlocked = $user && $user->company_id !== null
            && ! (bool) $user->company()->value('is_active');

        if ($user && (! $user->is_active || $companyBlocked)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = $companyBlocked
                ? 'Your company account is currently deactivated. Please contact Super Admin.'
                : __('auth.inactive');

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 403);
            }

            return redirect()->route('login')->withErrors([
                'login' => $message,
            ]);
        }

        return $next($request);
    }
}
