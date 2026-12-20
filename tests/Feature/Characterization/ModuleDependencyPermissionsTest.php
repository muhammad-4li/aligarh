<?php

namespace Tests\Feature\Characterization;

use Tests\TenantTestCase;

/**
 * B28: actions that are dependencies of an allowed permission (saving an edit, creating an invoice,
 * printing an ID card) were refused to every school user who is not a developer.
 */
class ModuleDependencyPermissionsTest extends TenantTestCase
{
    public function test_dependencies_of_allowed_permissions_are_allowed(): void
    {
        $user = $this->userWithPermissions(['students.index', 'students.edit', 'students.edit.post', 'students.card']);

        $this->actingAs($user)->get($this->tenantUrl('students/id-card/1'))->assertOk();
        // Reaches the controller (validation redirect), no longer the 403 page.
        $this->actingAs($user)->post($this->tenantUrl('students/edit/1'), [])->assertRedirect();
    }

    public function test_permissions_outside_the_school_modules_stay_refused(): void
    {
        $info = $this->tenant->system_info;
        $info['allowed_module_permissions'] = ['students.index'];
        $this->tenant->system_info = $info;
        $this->tenant->save();
        tenancy()->tenant->system_info = $info;

        try {
            $user = $this->userWithPermissions(['students.index', 'students.edit', 'students.edit.post']);
            $this->actingAs($user)->post($this->tenantUrl('students/edit/1'), [])->assertForbidden();
        } finally {
            $info = $this->tenant->system_info;
            unset($info['allowed_module_permissions']);
            $this->tenant->system_info = $info;
            $this->tenant->save();
            tenancy()->tenant->system_info = $info;
        }
    }
}
