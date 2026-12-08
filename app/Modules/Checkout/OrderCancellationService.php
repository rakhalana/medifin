<?php

namespace App\Modules\Checkout;

use App\Exceptions\OrderAlreadyShippedException;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Modules\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Cancels a single vendor order before shipment and atomically restores product stock.
 */
class OrderCancellationService
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Cancel an unshipped order inside an ACID transaction, restore stock, and update payment state.
     *
     * @throws OrderAlreadyShippedException When the order has already been shipped, delivered, or cancelled.
     */
    public function cancel(Order $order, User $actor, string $reason): Order
    {
        $updated = DB::transaction(function () use ($order, $reason): Order {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->where('id', $order->id)
                ->lockForUpdate()
                ->with(['items', 'payment'])
                ->firstOrFail();

            if (! $lockedOrder->isCancellable()) {
                throw new OrderAlreadyShippedException;
            }

            $previousStatus = $lockedOrder->status;

            // Lock products in deterministic order before restoring stock
            $items = $lockedOrder->items->sortBy('product_id');
            $productIds = $items->pluck('product_id')->unique()->values()->all();
            $products = Product::query()
                ->withTrashed()
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($items as $item) {
                $product = $products->get($item->product_id);
                if ($product !== null) {
                    $product->increment('stock', $item->quantity);
                }
            }

            $lockedOrder->forceFill([
                'status' => Order::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancel_reason' => trim($reason),
            ])->save();

            if ($lockedOrder->payment !== null) {
                if ($lockedOrder->payment->status === 'paid') {
                    $lockedOrder->payment->forceFill(['status' => 'refunded'])->save();
                } elseif (in_array($lockedOrder->payment->status, ['pending', 'pending_cod'], true)) {
                    $lockedOrder->payment->forceFill(['status' => 'cancelled'])->save();
                }
            }

            $lockedOrder->setAttribute('_previous_status', $previousStatus);

            return $lockedOrder;
        });

        $this->audit->record(
            action: 'order_cancelled',
            actorUserId: $actor->id,
            entityType: 'order',
            entityId: $updated->id,
            oldValues: ['status' => $updated->getAttribute('_previous_status')],
            newValues: ['status' => Order::STATUS_CANCELLED, 'cancel_reason' => $updated->cancel_reason],
        );

        return $updated->fresh(['items', 'payment', 'report', 'shop.city']);
    }
}
