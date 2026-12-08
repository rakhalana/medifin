<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Modules\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Authenticated user profile viewing, editing, and password update.
 */
class AccountController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Display the authenticated user's profile and password settings page.
     */
    public function show(Request $request): View
    {
        $user = $request->user()->load('city.province');
        $cities = City::query()
            ->where('is_active', true)
            ->with('province:id,name')
            ->orderBy('name')
            ->get();

        return view('storefront.account', [
            'user' => $user,
            'cities' => $cities,
        ]);
    }

    /**
     * Update mutable profile details (name, city, address, contact, PayPal ID, locale).
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today', 'after:1900-01-01'],
            'gender' => ['nullable', Rule::in(['male', 'female'])],
            'address' => ['required', 'string', 'min:5', 'max:500'],
            'city_id' => ['required', 'integer', Rule::exists('cities', 'id')->where('is_active', true)],
            'contact_no' => ['required', 'string', 'min:8', 'max:32', 'regex:/^[0-9+\-\s()]+$/'],
            'paypal_id' => ['nullable', 'string', 'max:160'],
            'preferred_locale' => ['required', Rule::in(['id', 'en'])],
        ]);

        $old = $user->only(['name', 'city_id', 'contact_no', 'paypal_id', 'preferred_locale']);

        $user->forceFill([
            'name' => trim($validated['name']),
            'date_of_birth' => $validated['date_of_birth'] ?: null,
            'gender' => $validated['gender'] ?: null,
            'address' => trim($validated['address']),
            'city_id' => (int) $validated['city_id'],
            'contact_no' => trim($validated['contact_no']),
            'paypal_id' => filled($validated['paypal_id'] ?? null) ? trim((string) $validated['paypal_id']) : null,
            'preferred_locale' => $validated['preferred_locale'],
        ])->save();

        $request->session()->put('locale', $user->preferred_locale);
        app()->setLocale($user->preferred_locale);

        $this->audit->record(
            action: 'profile_updated',
            actorUserId: $user->id,
            entityType: 'user',
            entityId: $user->id,
            oldValues: $old,
            newValues: $user->only(['name', 'city_id', 'contact_no', 'paypal_id', 'preferred_locale']),
            request: $request,
        );

        return redirect()->route('account.show')
            ->with('success', __('app.account.profile_saved'));
    }

    /**
     * Update the authenticated user's password after verifying the current password.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed', 'different:current_password'],
        ]);

        $user = $request->user();
        $user->forceFill([
            'password' => $validated['password'],
        ])->save();

        $request->session()->regenerate();

        $this->audit->record(
            action: 'password_changed',
            actorUserId: $user->id,
            entityType: 'user',
            entityId: $user->id,
            request: $request,
        );

        return redirect()->route('account.show')
            ->with('success', __('app.account.password_saved'));
    }
}
