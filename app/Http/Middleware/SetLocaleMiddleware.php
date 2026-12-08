<?php

namespace App\Http\Middleware;

use App\Modules\Settings\StoreSettingsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the active application locale ('id' or 'en') from session, user preference, or default setting.
 */
class SetLocaleMiddleware
{
    public function __construct(
        private readonly StoreSettingsService $settings
    ) {}

    /**
     * Apply the resolved user, session, or platform default locale to the current request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $supported = config('medifin.supported_locales', ['id', 'en']);
        $locale = $request->session()->get('locale')
            ?? $request->user()?->preferred_locale
            ?? $this->settings->defaultLocale();

        if (! in_array($locale, $supported, true)) {
            $locale = 'id';
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
