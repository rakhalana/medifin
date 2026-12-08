<?php

namespace App\Modules\Payment;

use App\Modules\Payment\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Str;

/**
 * Internal prepaid payment simulator for local development and LSP demonstration.
 *
 * Strictly extracts only the last 4 digits if a dummy card reference is entered;
 * full card numbers and CVV values are never stored.
 */
class SimulatedPrepaidAdapter implements PaymentGatewayInterface
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function charge(int $amountIdr, string $orderNumber, array $payload): PaymentResult
    {
        $outcome = (string) ($payload['simulate_outcome'] ?? 'success');
        $rawDigits = preg_replace('/\D+/', '', (string) ($payload['card_last4'] ?? ''));
        $last4 = $rawDigits !== null && $rawDigits !== ''
            ? substr($rawDigits, -4)
            : null;

        $reference = 'SIM-'.strtoupper(Str::random(10));

        if ($outcome === 'failed') {
            return new PaymentResult(
                successful: false,
                provider: 'simulated',
                referenceCode: $reference,
                bankName: $payload['bank_name'] ?? null,
                paypalId: $payload['paypal_id'] ?? null,
                cardLast4: $last4,
                failureReason: 'Simulated prepaid decline requested during checkout.',
            );
        }

        return new PaymentResult(
            successful: true,
            provider: 'simulated',
            referenceCode: $reference,
            bankName: $payload['bank_name'] ?? null,
            paypalId: $payload['paypal_id'] ?? null,
            cardLast4: $last4,
        );
    }
}
