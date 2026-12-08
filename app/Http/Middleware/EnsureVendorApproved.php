<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Prevents unapproved vendors (pending, rejected, suspended) from accessing full shop management routes.
 */
class EnsureVendorApproved
{
    /**
     * Handle an incoming request and redirect unapproved vendors to the shop status page.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->isVendor()) {
            abort(403, __('app.errors.forbidden'));
        }

        $shop = $user->shop;
        if ($shop === null || ! $shop->isApproved()) {
            return redirect('/vendor/status');
        }

        return $next($request);
    }
}
