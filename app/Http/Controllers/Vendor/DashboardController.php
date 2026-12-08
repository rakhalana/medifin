<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Modules\Report\MonthlySummaryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Vendor status landing (for pending/rejected/suspended shops) and approved vendor KPI dashboard.
 */
class DashboardController extends Controller
{
    public function __construct(
        private readonly MonthlySummaryService $monthlySummary,
    ) {}

    /**
     * Display pending, rejected, or suspended shop application status for the vendor.
     */
    public function status(Request $request): View
    {
        $shop = $request->user()->shop()->with('city.province')->first();

        return view('vendor.status', [
            'shop' => $shop,
        ]);
    }

    /**
     * Display approved vendor shop KPIs, low-stock alerts, and recent orders.
     */
    public function index(Request $request): View
    {
        $shop = $request->user()->shop()->with('city.province')->firstOrFail();
        $month = now()->format('Y-m');
        $summary = $this->monthlySummary->build($month, $shop->id);

        $recentOrders = Order::query()
            ->where('shop_id', $shop->id)
            ->with(['payment', 'items'])
            ->orderByDesc('created_at')
            ->limit(6)
            ->get();

        $lowStockProducts = Product::query()
            ->where('shop_id', $shop->id)
            ->where('is_active', true)
            ->where('stock', '<=', 5)
            ->orderBy('stock')
            ->limit(5)
            ->get();

        return view('vendor.dashboard', [
            'shop' => $shop,
            'activeProductsCount' => Product::query()->where('shop_id', $shop->id)->where('is_active', true)->count(),
            'lowStockCount' => Product::query()->where('shop_id', $shop->id)->where('is_active', true)->where('stock', '<=', 5)->count(),
            'awaitingShipmentCount' => Order::query()
                ->where('shop_id', $shop->id)
                ->whereIn('status', [Order::STATUS_PAID, Order::STATUS_COD_CONFIRMED, Order::STATUS_PROCESSING])
                ->count(),
            'month' => $month,
            'monthTotals' => $summary['totals'],
            'recentOrders' => $recentOrders,
            'lowStockProducts' => $lowStockProducts,
        ]);
    }
}
