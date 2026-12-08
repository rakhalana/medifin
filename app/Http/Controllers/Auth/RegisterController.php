<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Shop;
use App\Models\User;
use App\Modules\Audit\AuditLogger;
use App\Rules\UniqueIgnoreCase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Guest registration supporting both Buyer (10-field brief form, optional PayPal ID)
 * and Vendor shop application (starts with `pending` status awaiting Admin approval).
 */
class RegisterController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Render the tabbed Buyer and Vendor registration form.
     */
    public function show(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect(Auth::user()->defaultDashboardPath());
        }

        $activeTab = $request->query('type') === 'vendor' ? 'vendor' : 'buyer';
        if ($request->old('_form_type') === 'vendor') {
            $activeTab = 'vendor';
        } elseif ($request->old('_form_type') === 'buyer') {
            $activeTab = 'buyer';
        }

        $cities = City::query()
            ->where('is_active', true)
            ->with('province:id,name')
            ->orderBy('name')
            ->get();

        return view('auth.register', [
            'activeTab' => $activeTab,
            'cities' => $cities,
        ]);
    }

    /**
     * Register a new Buyer account using the 10-field registration workflow.
     */
    public function storeBuyer(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:64', 'regex:/^[a-zA-Z0-9._-]+$/', new UniqueIgnoreCase('users', 'username')],
            'name' => ['nullable', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:160', new UniqueIgnoreCase('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
            'date_of_birth' => ['required', 'date', 'before_or_equal:today', 'after:1900-01-01'],
            'gender' => ['required', Rule::in(['male', 'female'])],
            'address' => ['required', 'string', 'min:5', 'max:500'],
            'city_id' => ['required', 'integer', Rule::exists('cities', 'id')->where('is_active', true)],
            'contact_no' => ['required', 'string', 'min:8', 'max:32', 'regex:/^[0-9+\-\s()]+$/'],
            'paypal_id' => ['nullable', 'string', 'max:160'],
        ]);

        $username = trim($validated['username']);
        $displayName = trim((string) ($validated['name'] ?? ''));

        $user = User::query()->create([
            'user_code' => $this->generateUniqueUserCode('USR'),
            'username' => $username,
            'name' => $displayName !== '' ? $displayName : $username,
            'email' => Str::lower(trim($validated['email'])),
            'password' => $validated['password'],
            'date_of_birth' => $validated['date_of_birth'],
            'gender' => $validated['gender'],
            'address' => trim($validated['address']),
            'city_id' => (int) $validated['city_id'],
            'contact_no' => trim($validated['contact_no']),
            'paypal_id' => filled($validated['paypal_id'] ?? null) ? trim((string) $validated['paypal_id']) : null,
            'role' => User::ROLE_BUYER,
            'preferred_locale' => in_array(app()->getLocale(), ['id', 'en'], true) ? app()->getLocale() : 'id',
            'is_active' => true,
        ]);

        $this->audit->record(
            action: 'buyer_registered',
            actorUserId: $user->id,
            entityType: 'user',
            entityId: $user->id,
            newValues: ['user_code' => $user->user_code, 'username' => $user->username, 'city_id' => $user->city_id],
            request: $request,
        );

        return redirect()->route('login')
            ->with('success', __('app.auth.buyer_registered', ['code' => $user->user_code]));
    }

    /**
     * Submit a new Vendor account and pending shop application for Administrator review.
     */
    public function storeVendor(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:64', 'regex:/^[a-zA-Z0-9._-]+$/', new UniqueIgnoreCase('users', 'username')],
            'owner_name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:160', new UniqueIgnoreCase('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
            'contact_no' => ['required', 'string', 'min:8', 'max:32', 'regex:/^[0-9+\-\s()]+$/'],
            'shop_name' => ['required', 'string', 'min:3', 'max:140'],
            'city_id' => ['required', 'integer', Rule::exists('cities', 'id')->where('is_active', true)],
            'shop_address' => ['required', 'string', 'min:5', 'max:500'],
            'shop_description' => ['required', 'string', 'min:10', 'max:1000'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_no' => ['nullable', 'string', 'max:64'],
        ]);

        /** @var array{user: User, shop: Shop} $created */
        $created = DB::transaction(function () use ($validated): array {
            $user = User::query()->create([
                'user_code' => $this->generateUniqueUserCode('VND'),
                'username' => trim($validated['username']),
                'name' => trim($validated['owner_name']),
                'email' => Str::lower(trim($validated['email'])),
                'password' => $validated['password'],
                'address' => trim($validated['shop_address']),
                'city_id' => (int) $validated['city_id'],
                'contact_no' => trim($validated['contact_no']),
                'role' => User::ROLE_VENDOR,
                'preferred_locale' => in_array(app()->getLocale(), ['id', 'en'], true) ? app()->getLocale() : 'id',
                'is_active' => true,
            ]);

            $shop = Shop::query()->create([
                'owner_user_id' => $user->id,
                'name' => trim($validated['shop_name']),
                'slug' => $this->generateUniqueShopSlug($validated['shop_name']),
                'city_id' => (int) $validated['city_id'],
                'address' => trim($validated['shop_address']),
                'description' => trim($validated['shop_description']),
                'bank_name' => filled($validated['bank_name'] ?? null) ? trim((string) $validated['bank_name']) : null,
                'bank_account_no' => filled($validated['bank_account_no'] ?? null) ? trim((string) $validated['bank_account_no']) : null,
                'status' => Shop::STATUS_PENDING,
            ]);

            return ['user' => $user, 'shop' => $shop];
        });

        $this->audit->record(
            action: 'vendor_applied',
            actorUserId: $created['user']->id,
            entityType: 'shop',
            entityId: $created['shop']->id,
            newValues: ['shop_name' => $created['shop']->name, 'city_id' => $created['shop']->city_id, 'status' => Shop::STATUS_PENDING],
            request: $request,
        );

        return redirect()->route('login')
            ->with('success', __('app.auth.vendor_registered', ['shop' => $created['shop']->name]));
    }

    private function generateUniqueUserCode(string $prefix): string
    {
        do {
            $code = $prefix.'-'.strtoupper(Str::random(6));
        } while (User::withTrashed()->where('user_code', $code)->exists());

        return $code;
    }

    private function generateUniqueShopSlug(string $shopName): string
    {
        $base = Str::slug($shopName) ?: 'shop';
        $slug = $base;
        $counter = 2;

        while (Shop::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}
