<?php

namespace App\Support;

/**
 * Authoritative runtime gate for demo-only convenience features (1-click sign-in, payment simulator).
 *
 * Ensures passwordless demo sign-in stays disabled in `production` unless explicitly opted in
 * via `APP_DEMO_IN_PRODUCTION=true` for supervised presentations.
 */
final class DemoMode
{
    /**
     * Determine whether demo features are permitted in the active environment.
     */
    public static function isEnabled(): bool
    {
        if (! (bool) config('medifin.demo_mode', false)) {
            return false;
        }

        if (app()->environment('production') && ! (bool) config('medifin.allow_demo_in_production', false)) {
            return false;
        }

        return true;
    }
}
