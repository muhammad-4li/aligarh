<?php

namespace App\Support;

/**
 * Money on the API is a decimal string with two places ("1500.00"), so the SPA can use
 * big.js and never floats. Amounts are stored as whole rupees (int columns) today.
 */
final class Money
{
    public static function toApi(int|float|string|null $amount): ?string
    {
        if ($amount === null || $amount === '') {
            return null;
        }

        return number_format((float) $amount, 2, '.', '');
    }

    /** Parse an API amount ("1500.00", "1500", 1500) to whole rupees for the int columns. */
    public static function fromApi(int|float|string $amount): int
    {
        return (int) round((float) $amount);
    }
}
