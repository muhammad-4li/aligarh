<?php

namespace Tests\Feature\Spa;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TenantTestCase;

/**
 * Laravel builds a route's controller before the middleware that finds the school has run, so a constructor
 * that reads the database would read the wrong one. The other tests cannot see that: they start with the
 * school already loaded.
 */
class ControllerConstructionTest extends TenantTestCase
{
    public function test_no_controller_reads_the_database_while_it_is_built(): void
    {
        $controllers = collect(Route::getRoutes()->getRoutes())->filter(fn ($route) => str_starts_with((string) $route->getName(), 'spa.'))
            ->map(fn ($route) => $route->getControllerClass())->filter()->unique();
        $this->assertGreaterThan(20, $controllers->count());

        $queries = [];
        $current = null;
        DB::listen(function ($query) use (&$queries, &$current) {
            $queries[] = "{$current}: {$query->sql}";
        });
        foreach ($controllers as $current) {
            $this->app->make($current);
        }
        $this->assertSame([], $queries);
    }
}
