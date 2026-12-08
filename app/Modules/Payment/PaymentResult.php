<?php

namespace App\Modules\Payment;

/**
 * Immutable value object representing the outcome of a prepaid payment attempt.
 */
final class PaymentResult
{
    public function __construct(
        public readonly bool $successful,
        public readonly string $provider,
        public readonly string $referenceCode,
        public readonly ?string $bankName = null,
        public readonly ?string $paypalId = null,
        public readonly ?string $cardLast4 = null,
        public readonly ?string $failureReason = null,
    ) {}
}
