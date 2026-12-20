<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Dates on the API are always ISO (YYYY-MM-DD). The legacy screens use d/m/Y in places
 * (e.g. AcademicSession accessors); convert only here.
 */
final class Dates
{
    public static function iso(mixed $value): ?string
    {
        if ($value instanceof \DateTimeInterface) {
            return CarbonImmutable::instance($value)->toDateString();
        }

        if ($value === null || $value === '' || str_starts_with((string) $value, '0000-00-00')) {
            return null;
        }

        $value = (string) $value;

        return preg_match('#^\d{2}/\d{2}/\d{4}$#', $value)
            ? CarbonImmutable::createFromFormat('d/m/Y', $value)->toDateString()
            : CarbonImmutable::parse($value)->toDateString();
    }
}
