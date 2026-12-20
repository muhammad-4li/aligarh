<?php

namespace Tests\Feature\Api;

use Illuminate\Support\Facades\Route;
use OpenApi\Builder;
use OpenApi\Builder\Mode;
use Tests\TestCase;

/** Every guardian and TMS route is documented in the mobile API document, and it builds without errors. */
class MobileApiDocsTest extends TestCase
{
    public function test_every_mobile_route_has_a_documented_operation(): void
    {
        $document = json_decode((new Builder())->setMode(Mode::SPEC)->addSource(base_path('app/OpenApi/Mobile'))->build()->toJson(), true);

        $documented = [];
        foreach ($document['paths'] as $path => $operations) {
            foreach (array_keys($operations) as $method) {
                $documented[] = strtoupper($method) . ' ' . $path;
            }
        }

        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'api/guardian/') || str_starts_with($route->uri(), 'api/tms/'))
            ->flatMap(fn ($route) => collect($route->methods())
                ->reject(fn ($method) => $method === 'HEAD')
                ->map(fn ($method) => $method . ' /' . substr($route->uri(), strlen('api/'))))
            ->unique()->sort()->values()->all();

        $this->assertNotEmpty($routes);
        $this->assertSame([], array_values(array_diff($routes, $documented)), 'Routes without OpenAPI docs');
        $this->assertSame([], array_values(array_diff($documented, $routes)), 'Documented operations without a route');
    }
}
