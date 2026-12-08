<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\City;
use App\Models\Product;
use App\Models\Shop;
use App\Modules\Checkout\CodEligibilityService;
use App\Modules\Settings\StoreSettingsService;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Public multi-vendor product catalog and product detail view accessible to Visitors and Buyers.
 */
class CatalogController extends Controller
{
    public function __construct(
        private readonly StoreSettingsService $settings,
        private readonly CodEligibilityService $codEligibility,
    ) {}

    /**
     * Display the paginated public product catalog with search, category, brand, city, and sort filters.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $categorySlug = trim((string) $request->query('category', ''));
        $brandSlug = trim((string) $request->query('brand', ''));
        $cityId = $request->integer('city');
        $sort = (string) $request->query('sort', 'latest');

        $query = Product::query()
            ->publiclyVisible()
            ->with(['category:id,name,slug', 'brand:id,name,slug', 'unit:id,name,symbol', 'shop:id,name,slug,city_id', 'shop.city:id,name']);

        if ($search !== '') {
            $operator = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $pattern = '%'.$search.'%';
            $query->where(function (Builder $builder) use ($operator, $pattern): void {
                $builder
                    ->where('products.name', $operator, $pattern)
                    ->orWhere('products.product_code', $operator, $pattern)
                    ->orWhereHas('brand', fn (Builder $brandQuery) => $brandQuery->where('name', $operator, $pattern));
            });
        }

        if ($categorySlug !== '') {
            $query->whereHas('category', fn (Builder $catQuery) => $catQuery->where('slug', $categorySlug));
        }

        if ($brandSlug !== '') {
            $query->whereHas('brand', fn (Builder $brandQuery) => $brandQuery->where('slug', $brandSlug));
        }

        if ($cityId > 0) {
            $query->whereHas('shop', fn (Builder $shopQuery) => $shopQuery->where('city_id', $cityId));
        }

        match ($sort) {
            'price_asc' => $query->orderBy('products.unit_price', 'asc'),
            'price_desc' => $query->orderBy('products.unit_price', 'desc'),
            default => $query->orderByDesc('products.created_at')->orderBy('products.id'),
        };

        $products = $query->paginate(9)->withQueryString();

        $categories = Category::query()
            ->where('is_active', true)
            ->withCount(['products' => fn (Builder $q) => $q->publiclyVisible()])
            ->orderBy('name')
            ->get();

        $brands = Brand::query()
            ->where('is_active', true)
            ->withCount(['products' => fn (Builder $q) => $q->publiclyVisible()])
            ->orderBy('name')
            ->get();

        $cities = City::query()
            ->where('is_active', true)
            ->whereHas('shops', fn (Builder $q) => $q->where('status', Shop::STATUS_APPROVED))
            ->orderBy('name')
            ->get();

        return view('storefront.catalog', [
            'products' => $products,
            'categories' => $categories,
            'brands' => $brands,
            'cities' => $cities,
            'taxRate' => $this->settings->taxRatePercent(),
            'filters' => [
                'q' => $search,
                'category' => $categorySlug,
                'brand' => $brandSlug,
                'city' => $cityId > 0 ? $cityId : null,
                'sort' => $sort,
            ],
        ]);
    }

    /**
     * Display detailed product specifications, pre-tax/VAT breakdown, and COD eligibility.
     */
    public function show(Request $request, string $productCode): View
    {
        $product = Product::query()
            ->publiclyVisible()
            ->where('product_code', $productCode)
            ->with(['category', 'brand', 'unit', 'shop.city.province'])
            ->firstOrFail();

        $taxRate = $this->settings->taxRatePercent();
        $estimatedTax = Money::calculateTax($product->unit_price, $taxRate);
        $buyerCityId = $request->user()?->city_id;

        $relatedProducts = Product::query()
            ->publiclyVisible()
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->with(['brand:id,name', 'unit:id,symbol', 'shop:id,name,city_id', 'shop.city:id,name'])
            ->limit(3)
            ->get();

        return view('storefront.product-detail', [
            'product' => $product,
            'taxRate' => $taxRate,
            'estimatedTax' => $estimatedTax,
            'estimatedTotal' => $product->unit_price + $estimatedTax,
            'codEligible' => $this->codEligibility->isCodMethodEnabled()
                && $this->codEligibility->isEligible($product->shop->city_id, $buyerCityId),
            'relatedProducts' => $relatedProducts,
        ]);
    }
}
