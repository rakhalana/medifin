<?php

namespace App\Support;

/**
 * Currency formatting and tax-exclusive IDR rounding helpers.
 *
 * All monetary amounts in medif.in are stored as exact integer IDR (BIGINT).
 */
final class Money
{
    /**
     * Format an integer IDR value as Indonesian Rupiah (e.g., "Rp 180.000").
     */
    public static function idr(int $amount): string
    {
        $prefix = $amount < 0 ? '-Rp ' : 'Rp ';

        return $prefix.number_format(abs($amount), 0, ',', '.');
    }

    /**
     * Compute tax amount for a tax-exclusive subtotal using half-up integer rounding.
     */
    public static function calculateTax(int $subtotal, float $taxRatePercent): int
    {
        if ($subtotal <= 0 || $taxRatePercent <= 0.0) {
            return 0;
        }

        return (int) round(($subtotal * $taxRatePercent) / 100, 0, PHP_ROUND_HALF_UP);
    }

    /**
     * Format tax rate cleanly without trailing zeroes (e.g., 11.0 -> "11", 11.5 -> "11.5").
     */
    public static function formatRate(float $rate): string
    {
        return rtrim(rtrim(number_format($rate, 2, '.', ''), '0'), '.');
    }
}
