<?php

namespace Tests\Feature\Smoke;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Tests\TenantTestCase;

/**
 * Every legacy GET page without URL parameters must open for a Developer and be
 * refused for a user without the matching permission. This is the safety net for
 * the framework upgrades: a page that breaks shows up here first.
 */
class LegacyPagesTest extends TenantTestCase
{
    /**
     * Routes that are not normal screens: auth, docs, and AJAX helpers that answer
     * 404 on purpose when called without their query input or outside AJAX.
     */
    private const SKIP = [
        'logout',
        'login',
        'tenant.inactive',
        'tenant.api.documentation',
        'teacher.find',            // AJAX lookup, needs ?id
        'employee.find',           // AJAX lookup, needs ?id
        'fee.findstu',             // AJAX lookup, needs ?id
        'exam-reports.find.student', // AJAX lookup, needs ?id
        'expense.summary',         // AJAX only (abort 404 otherwise)
        'system-setting.logo',     // image file, 404 when the school has no logo
    ];

    /** @return array<string, Route> */
    private function pageRoutes(): array
    {
        return collect(RouteFacade::getRoutes()->getRoutes())
            ->filter(fn (Route $route) => in_array('GET', $route->methods(), true))
            ->filter(fn (Route $route) => in_array('route_has_permission', $route->gatherMiddleware(), true))
            ->filter(fn (Route $route) => $route->getName() && ! in_array($route->getName(), self::SKIP, true))
            ->filter(fn (Route $route) => ! str_contains($route->uri(), '{'))
            ->mapWithKeys(fn (Route $route) => [$route->getName() => $route])
            ->all();
    }

    public function test_every_page_opens_for_developer(): void
    {
        $failures = [];
        $this->actingAs($this->developer());

        foreach ($this->pageRoutes() as $name => $route) {
            $response = $this->get($this->tenantUrl(trim($route->uri())));
            $status = $response->getStatusCode();

            if ($status >= 500 || $status === 404 || $status === 403) {
                $failures[] = sprintf('%s (/%s) → %d %s', $name, $route->uri(), $status,
                    $response->exception ? get_class($response->exception) . ': ' . $response->exception->getMessage() : '');
            }
        }

        $this->assertNotEmpty($this->pageRoutes());
        $this->assertSame([], $failures, "Pages failing for Developer:\n" . implode("\n", $failures));
    }

    public function test_pages_are_refused_without_permission(): void
    {
        $failures = [];
        $this->actingAs($this->userWithPermissions([]));
        $ignored = config('permission.ignore_routes', []);

        foreach ($this->pageRoutes() as $name => $route) {
            if (in_array($name, $ignored, true)) {
                continue;
            }
            $response = $this->get($this->tenantUrl(trim($route->uri())));
            $status = $response->getStatusCode();

            if ($status !== 403) {
                $failures[] = sprintf('%s (/%s) → %d %s', $name, $route->uri(), $status, $response->headers->get('Location'));
            }
        }

        $this->assertSame([], $failures, "Pages not refused without permission:\n" . implode("\n", $failures));
    }
}
