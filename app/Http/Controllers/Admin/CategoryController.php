<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Modules\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin Master Module 3: Categories CRUD with active-product deletion guard.
 */
class CategoryController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    /**
     * List product categories with optional edit target.
     */
    public function index(Request $request): View
    {
        $editId = $request->integer('edit');
        $editing = $editId > 0 ? Category::query()->find($editId) : null;

        return view('admin.categories.index', [
            'categories' => Category::query()->withCount('products')->orderBy('name')->paginate(15),
            'editing' => $editing,
        ]);
    }

    /**
     * Store a new product category.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120', Rule::unique('categories', 'name')],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $slug = $this->uniqueSlug($validated['name']);
        $cat = Category::query()->create([
            'name' => trim($validated['name']),
            'slug' => $slug,
            'description' => filled($validated['description'] ?? null) ? trim((string) $validated['description']) : null,
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ]);

        $this->audit->record('admin_category_created', $request->user()->id, 'category', $cat->id, null, $cat->only(['name', 'slug', 'is_active']), $request);

        return redirect()->route('admin.categories.index')->with('success', __('portal.messages.saved'));
    }

    /**
     * Update an existing product category.
     */
    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120', Rule::unique('categories', 'name')->ignore($category->id)],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $old = $category->only(['name', 'slug', 'is_active']);
        $category->forceFill([
            'name' => trim($validated['name']),
            'slug' => $this->uniqueSlug($validated['name'], $category->id),
            'description' => filled($validated['description'] ?? null) ? trim((string) $validated['description']) : null,
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ])->save();

        $this->audit->record('admin_category_updated', $request->user()->id, 'category', $category->id, $old, $category->only(['name', 'slug', 'is_active']), $request);

        return redirect()->route('admin.categories.index')->with('success', __('portal.messages.saved'));
    }

    /**
     * Delete an unused category (blocked if referenced by products).
     */
    public function destroy(Request $request, Category $category): RedirectResponse
    {
        if ($category->products()->withTrashed()->exists()) {
            return redirect()->route('admin.categories.index')
                ->with('danger', __('portal.errors.master_in_use', ['name' => $category->name]));
        }

        $old = $category->only(['name', 'slug']);
        $category->delete();

        $this->audit->record('admin_category_deleted', $request->user()->id, 'category', $category->id, $old, null, $request);

        return redirect()->route('admin.categories.index')->with('info', __('portal.messages.deleted'));
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $n = 2;

        while (Category::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }
}
