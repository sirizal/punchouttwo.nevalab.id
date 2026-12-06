<?php

namespace App\Support\Cxml;

final class Cxml
{
    /**
     * Format a quantity without trailing zeros (2.0000 => "2").
     */
    public static function quantity(float|int|string $value): string
    {
        $formatted = number_format((float) $value, 4, '.', '');
        $formatted = rtrim(rtrim($formatted, '0'), '.');

        return $formatted === '' ? '0' : $formatted;
    }

    /**
     * Format a monetary amount with two decimals (6000000 => "6000000.00").
     */
    public static function money(float|int|string $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
