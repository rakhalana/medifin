<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Modules\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Allows an approved vendor to maintain their shop profile and bank reference details.
 */
class ShopProfileController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Render the shop profile and bank reference edit page for an approved vendor.
     */
    public function edit(Request $request): View
    {
        $shop = $request->user()->shop()->with('city.province')->firstOrFail();
        $cities = City::query()->where('is_active', true)->with('province:id,name')->orderBy('name')->get();

        return view('vendor.profile', [
            'shop' => $shop,
            'cities' => $cities,
        ]);
    }

    /**
     * Update shop profile details, city, and optional bank payout references.
     */
    public function update(Request $request): RedirectResponse
    {
        $shop = $request->user()->shop()->firstOrFail();

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:140'],
            'city_id' => ['required', 'integer', Rule::exists('cities', 'id')->where('is_active', true)],
            'address' => ['required', 'string', 'min:5', 'max:500'],
            'description' => ['required', 'string', 'min:10', 'max:1000'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_no' => ['nullable', 'string', 'max:64'],
        ]);

        $old = $shop->only(['name', 'city_id', 'address', 'bank_name', 'bank_account_no']);

        $shop->forceFill([
            'name' => trim($validated['name']),
            'city_id' => (int) $validated['city_id'],
            'address' => trim($validated['address']),
            'description' => trim($validated['description']),
            'bank_name' => filled($validated['bank_name'] ?? null) ? trim((string) $validated['bank_name']) : null,
            'bank_account_no' => filled($validated['bank_account_no'] ?? null) ? trim((string) $validated['bank_account_no']) : null,
        ])->save();

        $this->audit->record(
            action: 'vendor_shop_updated',
            actorUserId: $request->user()->id,
            entityType: 'shop',
            entityId: $shop->id,
            oldValues: $old,
            newValues: $shop->only(['name', 'city_id', 'address', 'bank_name', 'bank_account_no']),
            request: $request,
        );

        return redirect()->route('vendor.profile.edit')
            ->with('success', __('portal.messages.shop_profile_saved'));
    }
}
