<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Switches active application locale between Indonesian (id) and English (en).
 */
class LocaleController extends Controller
{
    /**
     * Persist the selected interface locale to the session and authenticated user profile.
     */
    public function switch(Request $request, string $locale): RedirectResponse
    {
        $supported = config('medifin.supported_locales', ['id', 'en']);

        if (in_array($locale, $supported, true)) {
            $request->session()->put('locale', $locale);

            if ($user = $request->user()) {
                $user->forceFill(['preferred_locale' => $locale])->save();
            }
        }

        return redirect()->back(fallback: '/');
    }
}
