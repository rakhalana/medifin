<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Province;
use App\Models\User;
use App\Modules\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin Master Module 7: Indonesian Provinces & Cities CRUD (addresses and COD validation).
 */
class RegionController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Display Indonesian provinces and cities management tabs.
     */
    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'provinces' ? 'provinces' : 'cities';
        $editProvince = $request->integer('edit_province') > 0 ? Province::query()->find($request->integer('edit_province')) : null;
        $editCity = $request->integer('edit_city') > 0 ? City::query()->find($request->integer('edit_city')) : null;

        if ($editProvince !== null) {
            $tab = 'provinces';
        } elseif ($editCity !== null) {
            $tab = 'cities';
        }

        return view('admin.regions.index', [
            'tab' => $tab,
            'provinces' => Province::query()->withCount('cities')->orderBy('name')->get(),
            'cities' => City::query()->with('province:id,name')->withCount('shops')->orderBy('name')->paginate(20)->withQueryString(),
            'editProvince' => $editProvince,
            'editCity' => $editCity,
        ]);
    }

    /**
     * Store a new Indonesian province.
     */
    public function storeProvince(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'min:1', 'max:10', Rule::unique('provinces', 'code')],
            'name' => ['required', 'string', 'min:2', 'max:120', Rule::unique('provinces', 'name')],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $province = Province::query()->create([
            'code' => trim($validated['code']),
            'name' => trim($validated['name']),
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ]);

        $this->audit->record('admin_province_created', $request->user()->id, 'province', $province->id, null, $province->only(['code', 'name']), $request);

        return redirect()->route('admin.regions.index', ['tab' => 'provinces'])->with('success', __('portal.messages.saved'));
    }

    /**
     * Update an existing province record.
     */
    public function updateProvince(Request $request, Province $province): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'min:1', 'max:10', Rule::unique('provinces', 'code')->ignore($province->id)],
            'name' => ['required', 'string', 'min:2', 'max:120', Rule::unique('provinces', 'name')->ignore($province->id)],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $old = $province->only(['code', 'name', 'is_active']);
        $province->forceFill([
            'code' => trim($validated['code']),
            'name' => trim($validated['name']),
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ])->save();

        $this->audit->record('admin_province_updated', $request->user()->id, 'province', $province->id, $old, $province->only(['code', 'name', 'is_active']), $request);

        return redirect()->route('admin.regions.index', ['tab' => 'provinces'])->with('success', __('portal.messages.saved'));
    }

    /**
     * Delete an unused province (blocked while child cities exist).
     */
    public function destroyProvince(Request $request, Province $province): RedirectResponse
    {
        if ($province->cities()->exists()) {
            return redirect()->route('admin.regions.index', ['tab' => 'provinces'])
                ->with('danger', __('portal.errors.master_in_use', ['name' => $province->name]));
        }

        $old = $province->only(['code', 'name']);
        $province->delete();

        $this->audit->record('admin_province_deleted', $request->user()->id, 'province', $province->id, $old, null, $request);

        return redirect()->route('admin.regions.index', ['tab' => 'provinces'])->with('info', __('portal.messages.deleted'));
    }

    /**
     * Store a new city or regency under a province.
     */
    public function storeCity(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'province_id' => ['required', 'integer', Rule::exists('provinces', 'id')],
            'name' => [
                'required',
                'string',
                'min:2',
                'max:120',
                Rule::unique('cities', 'name')->where('province_id', $request->integer('province_id')),
            ],
            'type' => ['required', Rule::in(['kota', 'kabupaten'])],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $city = City::query()->create([
            'province_id' => (int) $validated['province_id'],
            'name' => trim($validated['name']),
            'type' => $validated['type'],
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ]);

        $this->audit->record('admin_city_created', $request->user()->id, 'city', $city->id, null, $city->only(['province_id', 'name', 'type']), $request);

        return redirect()->route('admin.regions.index', ['tab' => 'cities'])->with('success', __('portal.messages.saved'));
    }

    /**
     * Update an existing city or regency record.
     */
    public function updateCity(Request $request, City $city): RedirectResponse
    {
        $validated = $request->validate([
            'province_id' => ['required', 'integer', Rule::exists('provinces', 'id')],
            'name' => [
                'required',
                'string',
                'min:2',
                'max:120',
                Rule::unique('cities', 'name')->where('province_id', $request->integer('province_id'))->ignore($city->id),
            ],
            'type' => ['required', Rule::in(['kota', 'kabupaten'])],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $old = $city->only(['province_id', 'name', 'type', 'is_active']);
        $city->forceFill([
            'province_id' => (int) $validated['province_id'],
            'name' => trim($validated['name']),
            'type' => $validated['type'],
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ])->save();

        $this->audit->record('admin_city_updated', $request->user()->id, 'city', $city->id, $old, $city->only(['province_id', 'name', 'type', 'is_active']), $request);

        return redirect()->route('admin.regions.index', ['tab' => 'cities'])->with('success', __('portal.messages.saved'));
    }

    /**
     * Delete an unused city (blocked while referenced by shops or users).
     */
    public function destroyCity(Request $request, City $city): RedirectResponse
    {
        if ($city->shops()->withTrashed()->exists() || User::withTrashed()->where('city_id', $city->id)->exists()) {
            return redirect()->route('admin.regions.index', ['tab' => 'cities'])
                ->with('danger', __('portal.errors.master_in_use', ['name' => $city->name]));
        }

        $old = $city->only(['province_id', 'name', 'type']);
        $city->delete();

        $this->audit->record('admin_city_deleted', $request->user()->id, 'city', $city->id, $old, null, $request);

        return redirect()->route('admin.regions.index', ['tab' => 'cities'])->with('info', __('portal.messages.deleted'));
    }
}
