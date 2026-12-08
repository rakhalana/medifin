<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Shop;
use App\Modules\Checkout\OrderShippingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin Master Module 8: Cross-vendor Orders & Shipping monitor / override.
 */
class OrderController extends Controller
{
    public function __construct(
        private readonly OrderShippingService $shippingService,
    ) {}

    /**
     * List cross-vendor orders with status, shop, payment type, and keyword filters.
     */
    public function index(Request $request): View
    {
        $status = trim((string) $request->query('status', ''));
        $shopId = $request->integer('shop_id');
        $paymentType = trim((string) $request->query('payment_type', ''));
        $search = trim((string) $request->query('q', ''));

        $query = Order::query()
            ->with(['payment', 'report', 'checkoutGroup:id,group_code']);

        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($shopId > 0) {
            $query->where('shop_id', $shopId);
        }
        if (in_array($paymentType, [Order::PAYMENT_PREPAID, Order::PAYMENT_POSTPAID], true)) {
            $query->where('payment_type', $paymentType);
        }
        if ($search !== '') {
            $op = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($op, $search): void {
                $q->where('order_number', $op, '%'.$search.'%')
                    ->orWhere('snapshot_name', $op, '%'.$search.'%')
                    ->orWhere('snapshot_user_code', $op, '%'.$search.'%');
            });
        }

        return view('admin.orders.index', [
            'orders' => $query->orderByDesc('created_at')->paginate(15)->withQueryString(),
            'shops' => Shop::query()->orderBy('name')->get(['id', 'name']),
            'filters' => [
                'status' => $status,
                'shop_id' => $shopId ?: null,
                'payment_type' => $paymentType,
                'q' => $search,
            ],
        ]);
    }

    /**
     * Display detailed cross-vendor order summary, split siblings, and status controls.
     */
    public function show(Order $order): View
    {
        $order->load(['items', 'payment', 'report', 'checkoutGroup.orders:id,checkout_group_id,order_number,snapshot_shop_name,status,grand_total']);

        return view('admin.orders.show', [
            'order' => $order,
            'nextStatuses' => $this->shippingService->allowedNextStatuses($order),
        ]);
    }

    /**
     * Advance an order's shipping status on behalf of the platform administrator.
     */
    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([Order::STATUS_PROCESSING, Order::STATUS_SHIPPED, Order::STATUS_DELIVERED])],
            'courier_name' => ['nullable', 'string', 'max:80'],
            'tracking_number' => ['nullable', 'string', 'max:80'],
        ]);

        try {
            $this->shippingService->transition(
                order: $order,
                actor: $request->user(),
                nextStatus: $validated['status'],
                courierName: $validated['courier_name'] ?? null,
                trackingNumber: $validated['tracking_number'] ?? null,
            );
        } catch (DomainException $e) {
            return back()->with('danger', $e->getMessage());
        }

        return redirect()->route('admin.orders.show', $order->order_number)
            ->with('success', __('portal.messages.order_status_updated', [
                'number' => $order->order_number,
                'status' => __('app.status.'.$validated['status']),
            ]));
    }
}
