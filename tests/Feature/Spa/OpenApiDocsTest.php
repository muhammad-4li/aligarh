<?php

namespace Tests\Feature\Spa;

use Illuminate\Support\Facades\Route;
use OpenApi\Builder;
use OpenApi\Builder\Mode;
use Tests\TestCase;

/** Every SPA API route is documented, and the document builds without errors. */
class OpenApiDocsTest extends TestCase
{
    public function test_every_spa_api_route_has_a_documented_operation(): void
    {
        $document = json_decode(
            (new Builder())
                ->setMode(Mode::SPEC)
                ->addSource(base_path('app/OpenApi/Spa'))
                ->addSource(base_path('app/Http/Controllers/Spa'))
                ->build()
                ->toJson(),
            true
        );

        $documented = [];
        foreach ($document['paths'] as $path => $operations) {
            foreach (array_keys($operations) as $method) {
                $documented[] = strtoupper($method) . ' ' . $path;
            }
        }

        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with((string) $route->getName(), 'spa.'))
            ->flatMap(fn ($route) => collect($route->methods())
                ->reject(fn ($method) => $method === 'HEAD')
                ->map(fn ($method) => $method . ' /' . substr($route->uri(), strlen('spa-api/v1/'))))
            ->sort()->values()->all();

        $this->assertNotEmpty($routes);
        $this->assertSame([], array_values(array_diff($routes, $documented)), 'Routes without OpenAPI docs');
        $this->assertSame([], array_values(array_diff($documented, $routes)), 'Documented operations without a route');
    }
}
