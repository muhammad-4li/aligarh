<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__ . '/../routes/console.php',
        using: function () {
            // 1. Central (landlord) domains. Registered first so they win over the school
            //    routes below, which have no domain constraint.
            foreach (config('tenancy.central_domains') as $domain) {
                Route::middleware('api')->prefix('api')->domain($domain)->group(base_path('routes/api.php'));
                Route::middleware('web')->domain($domain)->group(base_path('routes/web.php'));
            }

            // 2. Every school, identified by its own domain (stancl/tenancy).
            $tenant = [InitializeTenancyByDomain::class, PreventAccessFromCentralDomains::class, 'tenant.active'];

            Route::middleware(['web', ...$tenant])->group(base_path('routes/tenant_web.php'));
            Route::middleware(['web', ...$tenant])->group(base_path('routes/tenant_spa.php'));
            Route::middleware(['api', ...$tenant])->prefix('api')->group(base_path('routes/tenant_api.php'));
        },
    )
    // Listeners are registered explicitly (TenancyServiceProvider); discovery would register them twice.
    ->withEvents(discover: false)
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->group('api', [
            'throttle:60,1',
            SubstituteBindings::class,
        ]);

        // Browser safety headers on every answer (frames, file types, referrer, HTTPS).
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        // 7.1: signed-out people go to the new sign-in page, signed-in ones to the new interface.
        $middleware->redirectGuestsTo('/app/login');
        $middleware->redirectUsersTo('/app');

        $middleware->alias([
            'auth.active' => \App\Http\Middleware\AuthActive::class,
            'bindings' => SubstituteBindings::class,
            'tenant.active' => \App\Http\Middleware\EnsureTenantIsActive::class,
            'route_has_permission' => \App\Http\Middleware\RouteNamePermissionsMiddleware::class,
            'permission.route' => \App\Http\Middleware\EnsurePermission::class,
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'client' => \Laravel\Passport\Http\Middleware\EnsureClientIsResourceOwner::class,
            'scopes' => \Laravel\Passport\Http\Middleware\CheckToken::class,
            'scope' => \Laravel\Passport\Http\Middleware\CheckTokenForAnyScope::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // The SPA API always answers in JSON (validation 422, 401, 403, 404, 500 ...).
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('spa-api/*') || $request->expectsJson()
        );

        // An expired form (CSRF token) sends the user back to the form instead of a 419 page.
        $exceptions->render(function (TokenMismatchException $e, Request $request) {
            if ($request->is('spa-api/*')) {
                return null; // standard 419 JSON; the SPA fetches a fresh token and retries
            }

            return redirect()->back()
                ->withInput($request->except('password'))
                ->with(['toastrmsg' => [
                    'type' => 'warning',
                    'title' => 'Warning',
                    'msg' => 'TokenMismatchException',
                ]]);
        });

        // Keep the JSON shape the legacy screens and mobile apps expect, and remember the page.
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('spa-api/*')) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['error' => 'Unauthenticated.', 'msg' => 'Unauthenticated'], 401);
            }

            return redirect()->guest(route('login'))->with(['redirect' => url()->full()]);
        });
    })
    ->create();
