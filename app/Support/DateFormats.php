<?php

namespace App\Support;

/**
 * How the school wants dates and times shown in the app (System settings > Display).
 *
 * Saved in the school's system_info.general as the front end's dayjs pattern, e.g. "DD/MM/YYYY".
 * Only the patterns listed here can be saved, each with its PHP equivalent for any server-side text.
 * The API itself always sends ISO dates (see Dates::iso); only what people read changes.
 */
final class DateFormats
{
    public const DEFAULT_DATE = 'D MMM YYYY';

    public const DEFAULT_TIME = 'h:mm A';

    /** dayjs pattern => PHP date() pattern. */
    public const DATE = [
        'D MMM YYYY' => 'j M Y',      // 14 Oct 2025
        'D MMMM YYYY' => 'j F Y',     // 14 October 2025
        'DD/MM/YYYY' => 'd/m/Y',      // 14/10/2025
        'DD-MM-YYYY' => 'd-m-Y',      // 14-10-2025
        'DD.MM.YYYY' => 'd.m.Y',      // 14.10.2025
        'MM/DD/YYYY' => 'm/d/Y',      // 10/14/2025
        'MMM D, YYYY' => 'M j, Y',    // Oct 14, 2025
        'YYYY-MM-DD' => 'Y-m-d',      // 2025-10-14
    ];

    public const TIME = [
        'h:mm A' => 'g:i A',          // 2:30 PM
        'HH:mm' => 'H:i',             // 14:30
    ];

    /** @return array{date_format: string, time_format: string} */
    public static function current(): array
    {
        $general = tenancy()->tenant?->system_info['general'] ?? [];
        $date = $general['date_format'] ?? null;
        $time = $general['time_format'] ?? null;

        return [
            'date_format' => is_string($date) && isset(self::DATE[$date]) ? $date : self::DEFAULT_DATE,
            'time_format' => is_string($time) && isset(self::TIME[$time]) ? $time : self::DEFAULT_TIME,
        ];
    }

    /** A date as the school wants it read, e.g. for a message or a file name. */
    public static function date(?\DateTimeInterface $value): string
    {
        return $value ? $value->format(self::DATE[self::current()['date_format']]) : '';
    }

    public static function dateTime(?\DateTimeInterface $value): string
    {
        $current = self::current();

        return $value ? $value->format(self::DATE[$current['date_format']] . ', ' . self::TIME[$current['time_format']]) : '';
    }
}
