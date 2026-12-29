<?php

namespace App\Support;

/**
 * Phone numbers, with the same rules as resources/js/lib/contact.ts. Older records hold a mobile without
 * its 0 (3001234567), as the classic screens save it; that is the same number as 03001234567.
 */
final class Phone
{
    /** Digits only, with a leading + kept, and the 0 of a mobile put back. */
    public static function clean(?string $text): string
    {
        $text = trim((string) $text);
        $digits = (string) preg_replace('/\D/', '', $text);
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($text, '+') || preg_match('/^00[1-9]\d{7}/', $digits)) {
            // "+92 0300…" has a 0 too many.
            return (string) preg_replace('/^\+920/', '+92', '+' . preg_replace('/^00/', '', $digits));
        }

        return (string) preg_replace('/^3\d{9}$/', '0$0', $digits);
    }

    /** Why this cannot be a phone number, or null. */
    public static function problem(?string $text): ?string
    {
        if (trim((string) $text) === '') {
            return null;
        }
        $phone = self::clean($text);
        $digits = strlen(ltrim($phone, '+'));

        return match (true) {
            $phone === '' || preg_match('/[^\d+\s().\-]/', (string) $text) === 1 => 'Use digits only, e.g. 0300-1234567.',
            preg_match('/^\+?(\d)\1+$/', $phone) === 1 => 'This is not a real phone number.',
            str_starts_with($phone, '03') => $digits === 11 ? null : 'A mobile number has 11 digits, e.g. 0300-1234567.',
            str_starts_with($phone, '+92') => $digits === 12 ? null : 'Enter +92 and the 10 digits after the first 0, e.g. +92 300-1234567.',
            str_starts_with($phone, '+') => $digits >= 8 && $digits <= 15 ? null : 'Enter the country code and the whole number.',
            preg_match('/^(0800\d{5}|111\d{6}|92\d{10})$/', $phone) === 1 => null,
            str_starts_with($phone, '0') => $digits === 10 || $digits === 11 ? null : 'Enter the area code and number, e.g. 021-34567890.',
            default => 'Start with 0, e.g. 0300-1234567 or 021-34567890, or with + for another country.',
        };
    }

    /** The part that is the same however the number is written: 0300…, 92300…, +92 300… and 300… give 300…. */
    public static function core(?string $text): string
    {
        return (string) preg_replace('/^(0092|92|0)(?=\d{9,})/', '', (string) preg_replace('/\D/', '', (string) $text));
    }
}
