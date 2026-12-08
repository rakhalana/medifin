<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Immediately invalidates active sessions when an Administrator deactivates a user account.
 */
class EnsureUserIsActiveMiddleware
{
    /**
     * Handle an incoming request and force logout if the authenticated user is inactive.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();
        if ($user !== null && ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson() || $request->is('internal/*')) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'ACCOUNT_INACTIVE',
                        'message' => __('app.auth.account_inactive'),
                    ],
                    'request_id' => $request->attributes->get('request_id'),
                ], 401);
            }

            return redirect()->route('login')
                ->withErrors(['user_id' => __('app.auth.account_inactive')]);
        }

        return $next($request);
    }
}
