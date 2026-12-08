<?php

namespace Tests\Unit;

use App\Support\Csv;
use PHPUnit\Framework\TestCase;

/**
 * Verifies CSV cell formula-injection sanitization (CWE-1236).
 */
class CsvSanitizerTest extends TestCase
{
    public function test_neutralizes_formula_prefixes_while_preserving_safe_scalars(): void
    {
        $this->assertSame("'=CMD|'/C calc'!A0", Csv::sanitizeCell("=CMD|'/C calc'!A0"));
        $this->assertSame("'+1+1", Csv::sanitizeCell('+1+1'));
        $this->assertSame("'-2+3", Csv::sanitizeCell('-2+3'));
        $this->assertSame("'@SUM(1,2)", Csv::sanitizeCell('@SUM(1,2)'));
        $this->assertSame("'\t=1", Csv::sanitizeCell("\t=1"));
        $this->assertSame("'\r=1", Csv::sanitizeCell("\r=1"));
        $this->assertSame("' =1+1", Csv::sanitizeCell(' =1+1'));

        $this->assertSame('-', Csv::sanitizeCell('-'));
        $this->assertSame('', Csv::sanitizeCell(''));
        $this->assertNull(Csv::sanitizeCell(null));
        $this->assertSame('1', Csv::sanitizeCell(true));
        $this->assertSame('0', Csv::sanitizeCell(false));
        $this->assertSame(180000, Csv::sanitizeCell(180000));
        $this->assertSame(11.5, Csv::sanitizeCell(11.5));
        $this->assertSame('Tensimeter Digital', Csv::sanitizeCell('Tensimeter Digital'));
    }
}
