<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_formats_indonesian_rupiah_integers(): void
    {
        $this->assertSame('Rp 0', Money::idr(0));
        $this->assertSame('Rp 20.000', Money::idr(20000));
        $this->assertSame('Rp 1.520.000', Money::idr(1520000));
        $this->assertSame('-Rp 50.000', Money::idr(-50000));
    }

    public function test_calculates_exclusive_vat_with_brief_example(): void
    {
        // Brief example: 180.000 + (2 x 20.000) + 1.300.000 = 1.520.000 pre-tax
        $subtotal = 180000 + (2 * 20000) + 1300000;
        $tax = Money::calculateTax($subtotal, 11.0);

        $this->assertSame(1520000, $subtotal);
        $this->assertSame(167200, $tax);
        $this->assertSame(1687200, $subtotal + $tax);
    }

    public function test_formats_tax_rate_without_unnecessary_zeroes(): void
    {
        $this->assertSame('11', Money::formatRate(11.0));
        $this->assertSame('11.5', Money::formatRate(11.5));
        $this->assertSame('10.25', Money::formatRate(10.25));
    }
}
