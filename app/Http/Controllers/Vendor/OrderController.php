<?php

namespace App\Http\Controllers\Vendor;

use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Modules\Checkout\OrderShippingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Vendor-scoped order viewer and shipment status manager (strictly own shop).
 */
class OrderController extends Controller
{
    public function __construct(
        private readonly OrderShippingService $shippingService,
    ) {}

    /**
     * List orders belonging strictly to the authenticated vendor's shop.
     */
    public function index(Request $request): View
    {
        $shop = $request->user()->shop()->firstOrFail();
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        $query = Order::query()
            ->where('shop_id', $shop->id)
            ->with(['payment', 'items', 'report']);

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $op = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($op, $search): void {
                $q->where('order_number', $op, '%'.$search.'%')
                    ->orWhere('snapshot_name', $op, '%'.$search.'%');
            });
        }

        return view('vendor.orders.index', [
            'shop' => $shop,
            'orders' => $query->orderByDesc('created_at')->paginate(12)->withQueryString(),
            'activeStatus' => $status,
            'search' => $search,
        ]);
    }

    /**
     * Display vendor order details and available shipping status transitions.
     */
    public function show(Order $order): View
    {
        Gate::authorize('view', $order);
        $order->load(['items', 'payment', 'report', 'checkoutGroup:id,group_code']);

        return view('vendor.orders.show', [
            'order' => $order,
            'nextStatuses' => $this->shippingService->allowedNextStatuses($order),
        ]);
    }

    /**
     * Advance a vendor order along allowed shipping status transitions.
     */
    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('view', $order);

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

        return redirect()->route('vendor.orders.show', $order->order_number)
            ->with('success', __('portal.messages.order_status_updated', [
                'number' => $order->order_number,
                'status' => __('app.status.'.$validated['status']),
            ]));
    }
}
