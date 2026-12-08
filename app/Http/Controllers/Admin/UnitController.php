<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use App\Modules\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin Master Module 5: Medical device Units (Satuan Alat) CRUD.
 */
class UnitController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    /**
     * List measurement units with optional edit target.
     */
    public function index(Request $request): View
    {
        $editId = $request->integer('edit');
        $editing = $editId > 0 ? Unit::query()->find($editId) : null;

        return view('admin.units.index', [
            'units' => Unit::query()->withCount('products')->orderBy('name')->paginate(15),
            'editing' => $editing,
        ]);
    }

    /**
     * Store a new measurement unit.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:60', Rule::unique('units', 'name')],
            'symbol' => ['required', 'string', 'min:1', 'max:24', Rule::unique('units', 'symbol')],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $unit = Unit::query()->create([
            'name' => trim($validated['name']),
            'symbol' => strtolower(trim($validated['symbol'])),
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ]);

        $this->audit->record('admin_unit_created', $request->user()->id, 'unit', $unit->id, null, $unit->only(['name', 'symbol', 'is_active']), $request);

        return redirect()->route('admin.units.index')->with('success', __('portal.messages.saved'));
    }

    /**
     * Update an existing measurement unit.
     */
    public function update(Request $request, Unit $unit): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:60', Rule::unique('units', 'name')->ignore($unit->id)],
            'symbol' => ['required', 'string', 'min:1', 'max:24', Rule::unique('units', 'symbol')->ignore($unit->id)],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $old = $unit->only(['name', 'symbol', 'is_active']);
        $unit->forceFill([
            'name' => trim($validated['name']),
            'symbol' => strtolower(trim($validated['symbol'])),
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ])->save();

        $this->audit->record('admin_unit_updated', $request->user()->id, 'unit', $unit->id, $old, $unit->only(['name', 'symbol', 'is_active']), $request);

        return redirect()->route('admin.units.index')->with('success', __('portal.messages.saved'));
    }

    /**
     * Delete an unused unit (blocked if referenced by products).
     */
    public function destroy(Request $request, Unit $unit): RedirectResponse
    {
        if ($unit->products()->withTrashed()->exists()) {
            return redirect()->route('admin.units.index')
                ->with('danger', __('portal.errors.master_in_use', ['name' => $unit->name]));
        }

        $old = $unit->only(['name', 'symbol']);
        $unit->delete();

        $this->audit->record('admin_unit_deleted', $request->user()->id, 'unit', $unit->id, $old, null, $request);

        return redirect()->route('admin.units.index')->with('info', __('portal.messages.deleted'));
    }
}
