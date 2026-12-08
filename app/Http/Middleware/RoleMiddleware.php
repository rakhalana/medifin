<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces server-side role-based access control (RBAC) for buyer, vendor, and admin routes.
 */
class RoleMiddleware
{
    /**
     * Verify that the authenticated user is active and holds one of the required roles.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'error' => ['code' => 'UNAUTHENTICATED', 'message' => 'Authentication required.']], 401)
                : redirect()->guest('/login');
        }

        if (! $user->is_active || ! in_array($user->role, $roles, true)) {
            abort(403, __('app.errors.forbidden'));
        }

        return $next($request);
    }
}
