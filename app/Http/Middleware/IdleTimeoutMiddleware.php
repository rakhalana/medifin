<?php

namespace App\Http\Middleware;

use App\Modules\Settings\StoreSettingsService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authoritative server-side idle session auto-logout middleware (LSP Brief Section 7.1.2).
 *
 * Timeout duration is dynamically controlled by Administrator via `store_settings`.
 */
class IdleTimeoutMiddleware
{
    public function __construct(
        private readonly StoreSettingsService $settings
    ) {}

    /**
     * Enforce idle timeout expiration for authenticated sessions on every web request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        $timeoutSeconds = $this->settings->idleTimeoutMinutes() * 60;
        $lastActivity = $request->session()->get('medifin_last_activity_at');
        $now = time();

        if (is_int($lastActivity) && ($now - $lastActivity) > $timeoutSeconds) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson() || $request->is('internal/*')) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'SESSION_IDLE_EXPIRED',
                        'message' => __('app.errors.idle_expired'),
                    ],
                    'request_id' => $request->attributes->get('request_id'),
                ], 401);
            }

            return redirect('/login')->with('warning', __('app.errors.idle_expired'));
        }

        $request->session()->put('medifin_last_activity_at', $now);

        return $next($request);
    }
}
