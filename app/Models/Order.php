<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Per-vendor immutable order record created during checkout.
 */
class Order extends Model
{
    public const PAYMENT_PREPAID = 'prepaid';

    public const PAYMENT_POSTPAID = 'postpaid';

    public const STATUS_PENDING_PAYMENT = 'pending_payment';

    public const STATUS_COD_CONFIRMED = 'cod_confirmed';

    public const STATUS_PAID = 'paid';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_SHIPPED = 'shipped';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * Statuses where buyer cancellation is still permitted (before shipping).
     *
     * @var list<string>
     */
    public const CANCELLABLE_STATUSES = [
        self::STATUS_PENDING_PAYMENT,
        self::STATUS_COD_CONFIRMED,
        self::STATUS_PAID,
        self::STATUS_PROCESSING,
    ];

    protected $fillable = [
        'checkout_group_id',
        'order_number',
        'user_id',
        'shop_id',
        'payment_type',
        'status',
        'tax_rate_percent',
        'subtotal_amount',
        'tax_amount',
        'grand_total',
        'locale',
        'snapshot_user_code',
        'snapshot_name',
        'snapshot_address',
        'snapshot_city_id',
        'snapshot_city_name',
        'snapshot_phone',
        'snapshot_shop_name',
        'snapshot_shop_city',
        'courier_name',
        'tracking_number',
        'shipped_at',
        'delivered_at',
        'cancelled_at',
        'cancel_reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tax_rate_percent' => 'float',
            'subtotal_amount' => 'integer',
            'tax_amount' => 'integer',
            'grand_total' => 'integer',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<CheckoutGroup, $this>
     */
    public function checkoutGroup(): BelongsTo
    {
        return $this->belongsTo(CheckoutGroup::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Shop, $this>
     */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasOne<Payment, $this>
     */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    /**
     * @return HasOne<OrderReport, $this>
     */
    public function report(): HasOne
    {
        return $this->hasOne(OrderReport::class);
    }

    /**
     * Check whether the order can still be cancelled by the buyer.
     */
    public function isCancellable(): bool
    {
        return in_array($this->status, self::CANCELLABLE_STATUSES, true);
    }
}
