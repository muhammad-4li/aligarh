<?php
use Illuminate\Support\Facades\Route;

if (!function_exists('isActiveRoute')) {
    function isActiveRoute($routes, $output = 'active')
    {
        $current = Route::currentRouteName();

        if (is_array($routes)) {
            foreach ($routes as $route) {
                if (str_ends_with($route, '*')) {
                    if (str_starts_with($current, rtrim($route, '*'))) {
                        return $output;
                    }
                } else {
                    if ($current === $route) {
                        return $output;
                    }
                }
            }
            return '';
        }

        if (str_ends_with($routes, '*')) {
            return str_starts_with($current, rtrim($routes, '*')) ? $output : '';
        }

        return $current === $routes ? $output : '';
    }
}

if (!function_exists('array_merge_recursive_distinct')) {
    /**
     * Merge two arrays recursively; values from $array2 replace values in $array1
     * (unlike array_merge_recursive, which turns duplicate keys into lists).
     *
     * Used for tenant settings (system_info) merged over config('systemInfo').
     * Until now this function only came from a development package (flare client),
     * so it was missing when dev packages were not installed.
     */
    function array_merge_recursive_distinct(array $array1, array $array2): array
    {
        $merged = $array1;

        foreach ($array2 as $key => $value) {
            if (is_array($value) && isset($merged[$key]) && is_array($merged[$key])) {
                $merged[$key] = array_merge_recursive_distinct($merged[$key], $value);
            } else {
                $merged[$key] = $value;
            }
        }

        return $merged;
    }
}
