<?php

use Illuminate\Support\Facades\Facade;

return [

    'name' => env('APP_NAME', 'Aligarh'),

    // Force https:// in generated URLs (production behind TLS).
    'ssl' => env('APP_SSL', false),

    'env' => env('APP_ENV', 'production'),

    'debug' => (bool) env('APP_DEBUG', false),

    'url' => env('APP_URL', 'http://localhost'),

    // Schools are in Pakistan; TimeZone is the historical env name, APP_TIMEZONE also works.
    'timezone' => env('APP_TIMEZONE', env('TimeZone', 'Asia/Karachi')),

    'locale' => env('APP_LOCALE', 'en'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(explode(',', (string) env('APP_PREVIOUS_KEYS', ''))),
    ],

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

    // Service providers are listed in bootstrap/providers.php; packages are auto-discovered.

    'aliases' => Facade::defaultAliases()->merge([
        'Datatables' => Yajra\DataTables\Facades\DataTables::class,
        'PDF' => Barryvdh\DomPDF\Facade\Pdf::class,
    ])->toArray(),

];
