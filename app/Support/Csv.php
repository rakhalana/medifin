<?php

namespace App\Support;

/**
 * Neutralizes spreadsheet formula injection (CWE-1236) in exported CSV cells.
 */
final class Csv
{
    /**
     * Sanitize a scalar cell value before passing it to `fputcsv()`.
     */
    public static function sanitizeCell(mixed $value): string|int|float|null
    {
        if ($value === null) {
            return null;
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_int($value) || is_float($value)) {
            return $value;
        }

        $str = (string) $value;
        if ($str === '' || $str === '-') {
            return $str;
        }

        if (preg_match('/^[\t\r\n ]*[=+\-@]/', $str) === 1 || str_starts_with($str, "\t") || str_starts_with($str, "\r")) {
            return "'".$str;
        }

        return $str;
    }
}
