<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Parent group tying together split orders generated from a single multi-vendor checkout action.
 */
class CheckoutGroup extends Model
{
    protected $fillable = [
        'group_code',
        'user_id',
        'idempotency_key',
        'total_subtotal',
        'total_tax',
        'total_grand',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_subtotal' => 'integer',
            'total_tax' => 'integer',
            'total_grand' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
