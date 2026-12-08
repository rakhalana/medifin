<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use App\Models\Unit;
use App\Modules\Audit\AuditLogger;
use App\Modules\Catalog\ProductImageService;
use App\Modules\Settings\StoreSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin Master Module 6: Cross-vendor Product monitoring and full CRUD moderation.
 */
class ProductController extends Controller
{
    public function __construct(
        private readonly ProductImageService $imageService,
        private readonly StoreSettingsService $settings,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * List cross-vendor products with keyword, shop, and category filters.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $shopId = $request->integer('shop_id');
        $categoryId = $request->integer('category_id');

        $query = Product::query()
            ->with(['shop:id,name,status,city_id', 'shop.city:id,name', 'category:id,name', 'brand:id,name', 'unit:id,symbol']);

        if ($search !== '') {
            $op = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($op, $search): void {
                $q->where('name', $op, '%'.$search.'%')
                    ->orWhere('product_code', $op, '%'.$search.'%');
            });
        }

        if ($shopId > 0) {
            $query->where('shop_id', $shopId);
        }

        if ($categoryId > 0) {
            $query->where('category_id', $categoryId);
        }

        return view('admin.products.index', [
            'products' => $query->orderByDesc('updated_at')->paginate(15)->withQueryString(),
            'shops' => Shop::query()->orderBy('name')->get(['id', 'name', 'status']),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'taxRate' => $this->settings->taxRatePercent(),
            'filters' => ['q' => $search, 'shop_id' => $shopId ?: null, 'category_id' => $categoryId ?: null],
        ]);
    }

    /**
     * Render the product creation form for any approved shop.
     */
    public function create(): View
    {
        return view('admin.products.form', [
            'product' => new Product(['is_active' => true, 'stock' => 0]),
            'shops' => Shop::query()->where('status', Shop::STATUS_APPROVED)->with('city:id,name')->orderBy('name')->get(),
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'brands' => Brand::query()->where('is_active', true)->orderBy('name')->get(),
            'units' => Unit::query()->where('is_active', true)->orderBy('name')->get(),
            'taxRate' => $this->settings->taxRatePercent(),
            'isEdit' => false,
        ]);
    }

    /**
     * Validate and store a new product on behalf of the selected vendor shop.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'shop_id' => ['required', 'integer', Rule::exists('shops', 'id')],
            'product_code' => ['required', 'string', 'min:3', 'max:48', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('products', 'product_code')],
            'name' => ['required', 'string', 'min:3', 'max:180'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'brand_id' => ['required', 'integer', Rule::exists('brands', 'id')],
            'unit_id' => ['required', 'integer', Rule::exists('units', 'id')],
            'unit_price' => ['required', 'integer', 'min:100', 'max:1000000000'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $imageDisk = 'asset';
        $imagePath = 'images/products/default-device.svg';

        if ($request->hasFile('image')) {
            try {
                $stored = $this->imageService->store($request->file('image'));
                $imageDisk = $stored['disk'];
                $imagePath = $stored['path'];
            } catch (DomainException $e) {
                return back()->withInput()->withErrors(['image' => $e->getMessage()]);
            }
        }

        $product = Product::query()->create([
            'shop_id' => (int) $validated['shop_id'],
            'product_code' => trim($validated['product_code']),
            'name' => trim($validated['name']),
            'category_id' => (int) $validated['category_id'],
            'brand_id' => (int) $validated['brand_id'],
            'unit_id' => (int) $validated['unit_id'],
            'unit_price' => (int) $validated['unit_price'],
            'stock' => (int) $validated['stock'],
            'description' => filled($validated['description'] ?? null) ? trim((string) $validated['description']) : null,
            'image_disk' => $imageDisk,
            'image_path' => $imagePath,
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ]);

        $this->audit->record('admin_product_created', $request->user()->id, 'product', $product->id, null, $product->only(['shop_id', 'product_code', 'unit_price', 'stock']), $request);

        return redirect()->route('admin.products.index')
            ->with('success', __('portal.messages.product_created', ['name' => $product->name]));
    }

    /**
     * Render the product edit form.
     */
    public function edit(Product $product): View
    {
        return view('admin.products.form', [
            'product' => $product,
            'shops' => Shop::query()->with('city:id,name')->orderBy('name')->get(),
            'categories' => Category::query()->orderBy('name')->get(),
            'brands' => Brand::query()->orderBy('name')->get(),
            'units' => Unit::query()->orderBy('name')->get(),
            'taxRate' => $this->settings->taxRatePercent(),
            'isEdit' => true,
        ]);
    }

    /**
     * Validate and update a product and optional replacement photo.
     */
    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'shop_id' => ['required', 'integer', Rule::exists('shops', 'id')],
            'product_code' => ['required', 'string', 'min:3', 'max:48', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('products', 'product_code')->ignore($product->id)],
            'name' => ['required', 'string', 'min:3', 'max:180'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'brand_id' => ['required', 'integer', Rule::exists('brands', 'id')],
            'unit_id' => ['required', 'integer', Rule::exists('units', 'id')],
            'unit_price' => ['required', 'integer', 'min:100', 'max:1000000000'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $old = $product->only(['shop_id', 'product_code', 'unit_price', 'stock', 'is_active']);
        $updates = [
            'shop_id' => (int) $validated['shop_id'],
            'product_code' => trim($validated['product_code']),
            'name' => trim($validated['name']),
            'category_id' => (int) $validated['category_id'],
            'brand_id' => (int) $validated['brand_id'],
            'unit_id' => (int) $validated['unit_id'],
            'unit_price' => (int) $validated['unit_price'],
            'stock' => (int) $validated['stock'],
            'description' => filled($validated['description'] ?? null) ? trim((string) $validated['description']) : null,
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ];

        $oldImageProduct = null;
        if ($request->hasFile('image')) {
            try {
                $stored = $this->imageService->store($request->file('image'));
                $oldImageProduct = clone $product;
                $updates['image_disk'] = $stored['disk'];
                $updates['image_path'] = $stored['path'];
            } catch (DomainException $e) {
                return back()->withInput()->withErrors(['image' => $e->getMessage()]);
            }
        }

        $product->forceFill($updates)->save();

        if ($oldImageProduct !== null) {
            $this->imageService->deleteExisting($oldImageProduct);
        }

        $this->audit->record('admin_product_updated', $request->user()->id, 'product', $product->id, $old, $product->only(['shop_id', 'product_code', 'unit_price', 'stock', 'is_active']), $request);

        return redirect()->route('admin.products.index')
            ->with('success', __('portal.messages.product_updated', ['name' => $product->name]));
    }

    /**
     * Toggle active listing visibility for a product.
     */
    public function toggleActive(Request $request, Product $product): RedirectResponse
    {
        $old = $product->is_active;
        $product->forceFill(['is_active' => ! $old])->save();

        $this->audit->record('admin_product_toggled', $request->user()->id, 'product', $product->id, ['is_active' => $old], ['is_active' => $product->is_active], $request);

        return back()->with('success', __('portal.messages.saved'));
    }

    /**
     * Soft-delete a product record.
     */
    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $name = $product->name;
        $product->delete();

        $this->audit->record('admin_product_deleted', $request->user()->id, 'product', $product->id, ['product_code' => $product->product_code, 'name' => $name], null, $request);

        return redirect()->route('admin.products.index')
            ->with('info', __('portal.messages.product_deleted', ['name' => $name]));
    }
}
