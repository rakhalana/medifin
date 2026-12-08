<?php

namespace App\Modules\Payment\Contracts;

use App\Modules\Payment\PaymentResult;

/**
 * Strategy contract for prepaid payment adapters (simulated demo or future live gateway).
 */
interface PaymentGatewayInterface
{
    /**
     * Authorize and capture a prepaid payment amount (integer IDR).
     *
     * @param  array<string, mixed>  $payload
     */
    public function charge(int $amountIdr, string $orderNumber, array $payload): PaymentResult;
}
