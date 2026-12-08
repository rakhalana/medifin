<?php

namespace App\Http\Controllers\Vendor;

use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Modules\Audit\AuditLogger;
use App\Modules\Catalog\ProductImageService;
use App\Modules\Settings\StoreSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Approved vendor CRUD for products strictly scoped to their own shop.
 * All `unit_price` values entered are pre-tax IDR integers (+VAT applied separately at checkout).
 */
class ProductController extends Controller
{
    public function __construct(
        private readonly ProductImageService $imageService,
        private readonly StoreSettingsService $settings,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * List products belonging strictly to the authenticated vendor's shop.
     */
    public function index(Request $request): View
    {
        $shop = $request->user()->shop()->firstOrFail();
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->integer('category_id');

        $query = Product::query()
            ->where('shop_id', $shop->id)
            ->with(['category:id,name', 'brand:id,name', 'unit:id,name,symbol']);

        if ($search !== '') {
            $op = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($op, $search): void {
                $q->where('name', $op, '%'.$search.'%')
                    ->orWhere('product_code', $op, '%'.$search.'%');
            });
        }

        if ($categoryId > 0) {
            $query->where('category_id', $categoryId);
        }

        return view('vendor.products.index', [
            'shop' => $shop,
            'products' => $query->orderByDesc('updated_at')->paginate(12)->withQueryString(),
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'taxRate' => $this->settings->taxRatePercent(),
            'filters' => ['q' => $search, 'category_id' => $categoryId ?: null],
        ]);
    }

    /**
     * Render the product creation form for the vendor's shop.
     */
    public function create(Request $request): View
    {
        return view('vendor.products.form', [
            'product' => new Product(['is_active' => true, 'stock' => 0]),
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'brands' => Brand::query()->where('is_active', true)->orderBy('name')->get(),
            'units' => Unit::query()->where('is_active', true)->orderBy('name')->get(),
            'taxRate' => $this->settings->taxRatePercent(),
            'isEdit' => false,
        ]);
    }

    /**
     * Validate and store a new product under the vendor's shop.
     */
    public function store(Request $request): RedirectResponse
    {
        $shop = $request->user()->shop()->firstOrFail();

        $validated = $request->validate([
            'product_code' => ['required', 'string', 'min:3', 'max:48', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('products', 'product_code')],
            'name' => ['required', 'string', 'min:3', 'max:180'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'brand_id' => ['required', 'integer', Rule::exists('brands', 'id')->where('is_active', true)],
            'unit_id' => ['required', 'integer', Rule::exists('units', 'id')->where('is_active', true)],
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
            'shop_id' => $shop->id,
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

        $this->audit->record(
            action: 'vendor_product_created',
            actorUserId: $request->user()->id,
            entityType: 'product',
            entityId: $product->id,
            newValues: ['product_code' => $product->product_code, 'unit_price' => $product->unit_price, 'stock' => $product->stock],
            request: $request,
        );

        return redirect()->route('vendor.products.index')
            ->with('success', __('portal.messages.product_created', ['name' => $product->name]));
    }

    /**
     * Render the edit form for a vendor-owned product.
     */
    public function edit(Product $product): View
    {
        Gate::authorize('update', $product);

        return view('vendor.products.form', [
            'product' => $product,
            'categories' => Category::query()->where('is_active', true)->orWhere('id', $product->category_id)->orderBy('name')->get(),
            'brands' => Brand::query()->where('is_active', true)->orWhere('id', $product->brand_id)->orderBy('name')->get(),
            'units' => Unit::query()->where('is_active', true)->orWhere('id', $product->unit_id)->orderBy('name')->get(),
            'taxRate' => $this->settings->taxRatePercent(),
            'isEdit' => true,
        ]);
    }

    /**
     * Validate and update a vendor-owned product and optional replacement image.
     */
    public function update(Request $request, Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);

        $validated = $request->validate([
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

        $old = $product->only(['product_code', 'name', 'unit_price', 'stock', 'is_active']);
        $updates = [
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

        $this->audit->record(
            action: 'vendor_product_updated',
            actorUserId: $request->user()->id,
            entityType: 'product',
            entityId: $product->id,
            oldValues: $old,
            newValues: $product->only(['product_code', 'name', 'unit_price', 'stock', 'is_active']),
            request: $request,
        );

        return redirect()->route('vendor.products.index')
            ->with('success', __('portal.messages.product_updated', ['name' => $product->name]));
    }

    /**
     * Soft-delete a vendor-owned product.
     */
    public function destroy(Request $request, Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);

        $name = $product->name;
        $product->delete();

        $this->audit->record(
            action: 'vendor_product_deleted',
            actorUserId: $request->user()->id,
            entityType: 'product',
            entityId: $product->id,
            oldValues: ['product_code' => $product->product_code, 'name' => $name],
            request: $request,
        );

        return redirect()->route('vendor.products.index')
            ->with('info', __('portal.messages.product_deleted', ['name' => $name]));
    }
}
