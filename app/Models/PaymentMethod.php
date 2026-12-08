<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Master payment method and bank option displayed during checkout and on PDF reports.
 */
class PaymentMethod extends Model
{
    public const TYPE_PREPAID_CARD = 'prepaid_card';

    public const TYPE_PREPAID_PAYPAL = 'prepaid_paypal';

    public const TYPE_POSTPAID_COD = 'postpaid_cod';

    protected $fillable = [
        'code',
        'type',
        'name',
        'bank_name',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
