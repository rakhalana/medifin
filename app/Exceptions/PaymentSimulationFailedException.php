<?php

namespace App\Exceptions;

/**
 * Raised when simulated or external prepaid payment authorization fails.
 */
class PaymentSimulationFailedException extends DomainException
{
    public function __construct(string $shopName)
    {
        parent::__construct(
            __('app.errors.payment_failed', ['shop' => $shopName]),
            'PAYMENT_FAILED',
            422,
            ['shop' => $shopName],
        );
    }
}
