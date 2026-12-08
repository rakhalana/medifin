<?php

namespace App\Modules\Report;

use App\Models\Order;
use App\Support\Csv;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Aggregates monthly transaction summaries (DPP, VAT, Grand Total, Prepaid vs Postpaid)
 * across the entire platform (Admin) or scoped to a single shop (Vendor).
 */
class MonthlySummaryService
{
    /**
     * Normalize `YYYY-MM` input safely, defaulting to current month.
     */
    public function normalizeMonth(?string $month): string
    {
        if (is_string($month) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1) {
            return $month;
        }

        return now()->format('Y-m');
    }

    /**
     * Compute monthly totals, per-vendor breakdown, and detailed order list.
     *
     * @return array{
     *   month: string,
     *   totals: array<string, int>,
     *   by_shop: list<array<string, int|string>>,
     *   orders: Collection<int, Order>
     * }
     */
    public function build(string $month, ?int $shopId = null): array
    {
        $normalized = $this->normalizeMonth($month);
        $start = Carbon::createFromFormat('Y-m-d', $normalized.'-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        /** @var Collection<int, Order> $orders */
        $orders = Order::query()
            ->whereBetween('created_at', [$start, $end])
            ->when($shopId !== null && $shopId > 0, fn ($q) => $q->where('shop_id', $shopId))
            ->with(['payment', 'report'])
            ->orderByDesc('created_at')
            ->get();

        $totals = $this->summarizeCollection($orders);

        $byShop = $orders
            ->groupBy('shop_id')
            ->map(function (Collection $group): array {
                /** @var Order $first */
                $first = $group->first();
                $stats = $this->summarizeCollection($group);

                return [
                    'shop_id' => (int) $first->shop_id,
                    'shop_name' => $first->snapshot_shop_name,
                    'shop_city' => $first->snapshot_shop_city,
                    ...$stats,
                ];
            })
            ->sortByDesc('grand_total')
            ->values()
            ->all();

        return [
            'month' => $normalized,
            'totals' => $totals,
            'by_shop' => $byShop,
            'orders' => $orders,
        ];
    }

    /**
     * Format monthly summary orders into RFC 4180 CSV content.
     *
     * @param  Collection<int, Order>  $orders
     */
    public function toCsv(Collection $orders): string
    {
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            return '';
        }

        fputcsv($stream, [
            'order_number',
            'created_at',
            'shop_name',
            'shop_city',
            'buyer_code',
            'buyer_name',
            'destination_city',
            'payment_type',
            'status',
            'tax_rate_percent',
            'subtotal_idr',
            'tax_idr',
            'grand_total_idr',
            'email_status',
        ]);

        foreach ($orders as $order) {
            fputcsv($stream, array_map(
                [Csv::class, 'sanitizeCell'],
                [
                    $order->order_number,
                    $order->created_at?->toDateTimeString(),
                    $order->snapshot_shop_name,
                    $order->snapshot_shop_city,
                    $order->snapshot_user_code,
                    $order->snapshot_name,
                    $order->snapshot_city_name,
                    $order->payment_type,
                    $order->status,
                    $order->tax_rate_percent,
                    $order->subtotal_amount,
                    $order->tax_amount,
                    $order->grand_total,
                    $order->report?->email_status ?? '-',
                ]
            ));
        }

        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        return $csv;
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @return array<string, int>
     */
    private function summarizeCollection(Collection $orders): array
    {
        $active = $orders->filter(fn (Order $o): bool => $o->status !== Order::STATUS_CANCELLED);
        $cancelled = $orders->filter(fn (Order $o): bool => $o->status === Order::STATUS_CANCELLED);

        return [
            'total_orders' => $orders->count(),
            'active_orders' => $active->count(),
            'cancelled_orders' => $cancelled->count(),
            'prepaid_orders' => $active->where('payment_type', Order::PAYMENT_PREPAID)->count(),
            'postpaid_orders' => $active->where('payment_type', Order::PAYMENT_POSTPAID)->count(),
            'subtotal' => (int) $active->sum('subtotal_amount'),
            'tax_amount' => (int) $active->sum('tax_amount'),
            'grand_total' => (int) $active->sum('grand_total'),
        ];
    }
}
