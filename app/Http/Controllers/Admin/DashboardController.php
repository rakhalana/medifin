<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use App\Modules\Report\MonthlySummaryService;
use Illuminate\View\View;

/**
 * Administrator overview dashboard displaying platform KPIs, pending shop approvals, and recent orders.
 */
class DashboardController extends Controller
{
    public function __construct(
        private readonly MonthlySummaryService $monthlySummary,
    ) {}

    /**
     * Display platform KPIs, pending vendor approval queue, and recent orders.
     */
    public function index(): View
    {
        $month = now()->format('Y-m');
        $summary = $this->monthlySummary->build($month);

        return view('admin.dashboard', [
            'month' => $month,
            'monthTotals' => $summary['totals'],
            'pendingShopsCount' => Shop::query()->where('status', Shop::STATUS_PENDING)->count(),
            'approvedShopsCount' => Shop::query()->where('status', Shop::STATUS_APPROVED)->count(),
            'activeProductsCount' => Product::query()->where('is_active', true)->count(),
            'buyersCount' => User::query()->where('role', User::ROLE_BUYER)->count(),
            'pendingShops' => Shop::query()
                ->where('status', Shop::STATUS_PENDING)
                ->with(['owner:id,name,username,email', 'city:id,name'])
                ->orderBy('created_at')
                ->limit(5)
                ->get(),
            'recentOrders' => Order::query()
                ->with(['payment'])
                ->orderByDesc('created_at')
                ->limit(6)
                ->get(),
        ]);
    }
}
