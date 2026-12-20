<?php

namespace Tests\Feature\Upgrade;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Phase 7 (D14): every route of the old screens is listed in docs/upgrade/LEGACY_MAP.md with where
 * its work is done in the new UI, so no old screen is removed before its replacement exists.
 */
class LegacyRouteMapTest extends TestCase
{
    private const NOT_OLD_SCREENS = ['spa', 'print.', 'l5-swagger', 'passport', 'debugbar', 'sanctum', 'ignition', 'stancl', 'tenant.api', 'guardian.login', 'tms.login'];

    public function test_every_old_screen_route_is_mapped(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => $route->getName() !== null && ! str_starts_with($route->getName(), 'generated::'))
            ->reject(fn ($route) => collect(self::NOT_OLD_SCREENS)->contains(fn ($prefix) => str_starts_with($route->getName(), $prefix)))
            ->reject(fn ($route) => str_starts_with($route->uri(), 'api/') || str_starts_with($route->uri(), 'spa-api') || $route->uri() === 'app/{any?}')
            ->map(fn ($route) => $route->getName())->unique()->sort()->values()->all();

        preg_match_all('/^\| `([^`]+)` \|/m', file_get_contents(base_path('docs/upgrade/LEGACY_MAP.md')), $matches);
        $mapped = collect($matches[1])->sort()->values()->all();

        $this->assertNotEmpty($routes);
        $this->assertSame([], array_values(array_diff($routes, $mapped)), 'Old routes missing from docs/upgrade/LEGACY_MAP.md');
        $this->assertSame([], array_values(array_diff($mapped, $routes)), 'Mapped routes that no longer exist');
    }
}
