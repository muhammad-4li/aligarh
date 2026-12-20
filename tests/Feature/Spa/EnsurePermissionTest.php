<?php

namespace Tests\Feature\Spa;

use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;
use Tests\TenantTestCase;

/** permission.route:<legacy route name> on SPA API routes. */
class EnsurePermissionTest extends TenantTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', InitializeTenancyByDomain::class, PreventAccessFromCentralDomains::class, 'tenant.active', 'auth', 'auth.active'])
            ->prefix('spa-api/v1/_test')
            ->group(function () {
                Route::get('students', fn () => ['ok' => true])->middleware('permission.route:students.index');
                Route::get('either', fn () => ['ok' => true])->middleware('permission.route:students.index,fee.index');
            });
    }

    public function test_role_with_the_permission_is_let_through(): void
    {
        $this->actingAs($this->userWithPermissions(['students.index']))
            ->getJson($this->tenantUrl('spa-api/v1/_test/students'))
            ->assertOk()->assertJson(['ok' => true]);
    }

    public function test_role_without_the_permission_gets_403_json(): void
    {
        $this->actingAs($this->userWithPermissions(['dashboard']))
            ->getJson($this->tenantUrl('spa-api/v1/_test/students'))
            ->assertForbidden()
            ->assertJsonStructure(['message']);
    }

    public function test_any_of_several_permissions_is_enough(): void
    {
        $this->actingAs($this->userWithPermissions(['fee.index']))
            ->getJson($this->tenantUrl('spa-api/v1/_test/either'))
            ->assertOk();
    }

    public function test_module_switched_off_for_the_school_is_refused_even_with_the_permission(): void
    {
        $this->switchOffEverythingBut(['dashboard']);

        $this->actingAs($this->userWithPermissions(['students.index']))
            ->getJson($this->tenantUrl('spa-api/v1/_test/students'))
            ->assertForbidden();
    }

    public function test_developer_is_not_limited_by_the_school_modules(): void
    {
        $this->switchOffEverythingBut(['dashboard']);

        $this->actingAs($this->developer())
            ->getJson($this->tenantUrl('spa-api/v1/_test/students'))
            ->assertOk();
    }

    public function test_guest_gets_401(): void
    {
        $this->getJson($this->tenantUrl('spa-api/v1/_test/students'))->assertStatus(401);
    }

    private function switchOffEverythingBut(array $permissions): void
    {
        $info = $this->tenant->system_info ?? [];
        $info['allowed_module_permissions'] = $permissions;
        $this->tenant->system_info = $info;
        $this->tenant->save();
    }
}
