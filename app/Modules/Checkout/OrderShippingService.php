<?php

namespace App\Modules\Checkout;

use App\Exceptions\DomainException;
use App\Models\Order;
use App\Models\User;
use App\Modules\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Enforces valid shipping order state transitions for both Vendor (own shop) and Admin (all shops).
 *
 * Transitioning to `shipped` stamps `shipped_at` and permanently locks buyer cancellation.
 * Transitioning a COD order to `delivered` automatically settles its `payment` status to `paid`.
 */
class OrderShippingService
{
    /**
     * Allowed forward transitions in the order lifecycle.
     *
     * @var array<string, list<string>>
     */
    public const ALLOWED_TRANSITIONS = [
        Order::STATUS_PAID => [Order::STATUS_PROCESSING, Order::STATUS_SHIPPED],
        Order::STATUS_COD_CONFIRMED => [Order::STATUS_PROCESSING, Order::STATUS_SHIPPED],
        Order::STATUS_PROCESSING => [Order::STATUS_SHIPPED],
        Order::STATUS_SHIPPED => [Order::STATUS_DELIVERED],
    ];

    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Return allowed next statuses for the given order.
     *
     * @return list<string>
     */
    public function allowedNextStatuses(Order $order): array
    {
        return self::ALLOWED_TRANSITIONS[$order->status] ?? [];
    }

    /**
     * Advance an order to the next valid shipping status and record an audit entry.
     */
    public function transition(
        Order $order,
        User $actor,
        string $nextStatus,
        ?string $courierName = null,
        ?string $trackingNumber = null,
    ): Order {
        $result = DB::transaction(function () use ($order, $nextStatus, $courierName, $trackingNumber): array {
            /** @var Order $locked */
            $locked = Order::query()
                ->where('id', $order->id)
                ->lockForUpdate()
                ->with('payment')
                ->firstOrFail();

            $allowed = self::ALLOWED_TRANSITIONS[$locked->status] ?? [];
            if (! in_array($nextStatus, $allowed, true)) {
                throw new DomainException(
                    __('portal.errors.invalid_status_transition', [
                        'from' => __('app.status.'.$locked->status),
                        'to' => __('app.status.'.$nextStatus),
                    ]),
                    'INVALID_STATUS_TRANSITION',
                    409,
                );
            }

            $old = [
                'status' => $locked->status,
                'courier_name' => $locked->courier_name,
                'tracking_number' => $locked->tracking_number,
            ];

            $updates = ['status' => $nextStatus];

            if (filled($courierName)) {
                $updates['courier_name'] = trim((string) $courierName);
            }
            if (filled($trackingNumber)) {
                $updates['tracking_number'] = trim((string) $trackingNumber);
            }

            if ($nextStatus === Order::STATUS_SHIPPED && $locked->shipped_at === null) {
                $updates['shipped_at'] = now();
            }

            if ($nextStatus === Order::STATUS_DELIVERED && $locked->delivered_at === null) {
                $updates['delivered_at'] = now();

                if ($locked->payment !== null && $locked->payment->status === 'pending_cod') {
                    $locked->payment->forceFill([
                        'status' => 'paid',
                        'paid_at' => now(),
                    ])->save();
                }
            }

            $locked->forceFill($updates)->save();

            return ['order' => $locked, 'old' => $old];
        });

        /** @var Order $updated */
        $updated = $result['order'];

        $this->audit->record(
            action: 'order_status_updated',
            actorUserId: $actor->id,
            entityType: 'order',
            entityId: $updated->id,
            oldValues: $result['old'],
            newValues: [
                'status' => $updated->status,
                'courier_name' => $updated->courier_name,
                'tracking_number' => $updated->tracking_number,
            ],
        );

        return $updated->fresh(['items', 'payment', 'report', 'shop.city']);
    }
}
