<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Modules\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin Master Module 4: Medical device Brands (Merek) CRUD.
 */
class BrandController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    /**
     * List medical device brands with optional edit target.
     */
    public function index(Request $request): View
    {
        $editId = $request->integer('edit');
        $editing = $editId > 0 ? Brand::query()->find($editId) : null;

        return view('admin.brands.index', [
            'brands' => Brand::query()->withCount('products')->orderBy('name')->paginate(15),
            'editing' => $editing,
        ]);
    }

    /**
     * Store a new medical device brand.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120', Rule::unique('brands', 'name')],
            'country' => ['nullable', 'string', 'max:80'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $brand = Brand::query()->create([
            'name' => trim($validated['name']),
            'slug' => $this->uniqueSlug($validated['name']),
            'country' => filled($validated['country'] ?? null) ? trim((string) $validated['country']) : null,
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ]);

        $this->audit->record('admin_brand_created', $request->user()->id, 'brand', $brand->id, null, $brand->only(['name', 'country', 'is_active']), $request);

        return redirect()->route('admin.brands.index')->with('success', __('portal.messages.saved'));
    }

    /**
     * Update an existing medical device brand.
     */
    public function update(Request $request, Brand $brand): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120', Rule::unique('brands', 'name')->ignore($brand->id)],
            'country' => ['nullable', 'string', 'max:80'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $old = $brand->only(['name', 'country', 'is_active']);
        $brand->forceFill([
            'name' => trim($validated['name']),
            'slug' => $this->uniqueSlug($validated['name'], $brand->id),
            'country' => filled($validated['country'] ?? null) ? trim((string) $validated['country']) : null,
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ])->save();

        $this->audit->record('admin_brand_updated', $request->user()->id, 'brand', $brand->id, $old, $brand->only(['name', 'country', 'is_active']), $request);

        return redirect()->route('admin.brands.index')->with('success', __('portal.messages.saved'));
    }

    /**
     * Delete an unused brand (blocked if referenced by products).
     */
    public function destroy(Request $request, Brand $brand): RedirectResponse
    {
        if ($brand->products()->withTrashed()->exists()) {
            return redirect()->route('admin.brands.index')
                ->with('danger', __('portal.errors.master_in_use', ['name' => $brand->name]));
        }

        $old = $brand->only(['name', 'slug']);
        $brand->delete();

        $this->audit->record('admin_brand_deleted', $request->user()->id, 'brand', $brand->id, $old, null, $request);

        return redirect()->route('admin.brands.index')->with('info', __('portal.messages.deleted'));
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'brand';
        $slug = $base;
        $n = 2;

        while (Brand::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }
}
