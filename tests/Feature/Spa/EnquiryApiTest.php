<?php

namespace Tests\Feature\Spa;

use Illuminate\Support\Facades\DB;
use Tests\TenantTestCase;

/** Admission enquiries and admitting a child from one (demo school, today 2025-10-20). */
class EnquiryApiTest extends TenantTestCase
{
    private function as(array $permissions)
    {
        return $this->actingAs($this->userWithPermissions($permissions));
    }

    private function enquiry(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Ayesha Khan', 'father_name' => 'Imran Khan', 'gender' => 'Female',
            'class_id' => DB::table('classes')->where('numeric_name', 1)->value('id'),
            'phone' => '03219876543', 'date_of_visiting' => '2025-10-18', 'date_of_birth' => '2018-03-01',
            'last_school' => 'Little Stars', 'remarks' => 'Will visit again with documents',
        ], $overrides);
    }

    public function test_recording_listing_and_editing_enquiries(): void
    {
        $user = $this->userWithPermissions(['visitors.index', 'visitors.create', 'visitors.profile', 'visitors.edit']);

        $id = $this->actingAs($user)->postJson($this->tenantUrl('spa-api/v1/enquiries'), $this->enquiry())
            ->assertCreated()
            ->assertJsonPath('data.class.name', 'Class 1')
            ->assertJsonPath('data.student', null)
            ->json('data.id');

        $this->actingAs($user)->getJson($this->tenantUrl('spa-api/v1/enquiries?filter[status]=waiting&search=Imran'))
            ->assertOk()->assertJsonPath('data.0.id', $id)->assertJsonPath('meta.total', 1);

        $this->actingAs($user)->putJson($this->tenantUrl("spa-api/v1/enquiries/{$id}"), $this->enquiry(['remarks' => 'Documents received']))
            ->assertOk()->assertJsonPath('data.remarks', 'Documents received');

        $this->actingAs($user)->postJson($this->tenantUrl('spa-api/v1/enquiries'), ['name' => 'Only a name'])
            ->assertStatus(422)->assertJsonValidationErrors(['father_name', 'gender', 'class_id', 'phone', 'date_of_visiting']);
    }

    public function test_permissions(): void
    {
        $this->as(['students.index'])->getJson($this->tenantUrl('spa-api/v1/enquiries'))->assertForbidden();
        $this->as(['visitors.index'])->postJson($this->tenantUrl('spa-api/v1/enquiries'), $this->enquiry())->assertForbidden();
    }

    public function test_admitting_from_an_enquiry_links_it_once(): void
    {
        $id = $this->as(['visitors.create', 'visitors.profile'])->postJson($this->tenantUrl('spa-api/v1/enquiries'), $this->enquiry())->json('data.id');
        $class = DB::table('classes')->where('numeric_name', 1)->first();
        $section = DB::table('sections')->where('class_id', $class->id)->first();
        $admission = [
            'name' => 'Ayesha Khan', 'father_name' => 'Imran Khan', 'gender' => 'Female', 'date_of_birth' => '2018-03-01',
            'guardian_id' => 1, 'guardian_relation' => 'Father', 'class_id' => $class->id, 'section_id' => $section->id,
            'gr_number' => '300', 'date_of_admission' => '2025-10-20', 'date_of_enrolled' => '2025-10-20', 'tuition_fee' => 2500,
            'enquiry_id' => $id,
        ];

        // Only students.create.visitor: admitting needs an enquiry.
        $this->as(['students.create.visitor', 'students.profile'])
            ->postJson($this->tenantUrl('spa-api/v1/students'), ['enquiry_id' => null] + $admission)
            ->assertStatus(422)->assertJsonValidationErrors('enquiry_id');

        $student = $this->as(['students.create.visitor', 'students.profile'])
            ->postJson($this->tenantUrl('spa-api/v1/students'), $admission)
            ->assertCreated()->json('data.id');

        $this->as(['visitors.profile'])->getJson($this->tenantUrl("spa-api/v1/enquiries/{$id}"))
            ->assertJsonPath('data.student.id', $student)->assertJsonPath('data.student.name', 'Ayesha Khan');

        $this->as(['students.add'])
            ->postJson($this->tenantUrl('spa-api/v1/students'), ['gr_number' => '301'] + $admission)
            ->assertStatus(422)->assertJsonPath('errors.enquiry_id.0', 'This enquiry has already been admitted.');
    }

    public function test_deleting_an_enquiry(): void
    {
        $id = $this->as(['visitors.create', 'visitors.profile'])->postJson($this->tenantUrl('spa-api/v1/enquiries'), $this->enquiry())->json('data.id');

        $this->as(['visitors.index'])->deleteJson($this->tenantUrl("spa-api/v1/enquiries/{$id}"))->assertForbidden();
        $this->as(['visitors.delete'])->deleteJson($this->tenantUrl("spa-api/v1/enquiries/{$id}"))->assertNoContent();
        $this->assertDatabaseMissing('visitor_students', ['id' => $id], 'tenant');
    }
}
