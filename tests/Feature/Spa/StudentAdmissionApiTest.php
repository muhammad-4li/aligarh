<?php

namespace Tests\Feature\Spa;

use App\Model\StoredFile;
use App\Services\Files\FileStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TenantTestCase;

/** Admitting and editing students (demo school, today 2025-10-20, classes C1 and C2 with section A). */
class StudentAdmissionApiTest extends TenantTestCase
{
    private function as(array $permissions)
    {
        return $this->actingAs($this->userWithPermissions($permissions));
    }

    private function classAndSection(int $numeric): array
    {
        $class = DB::table('classes')->where('numeric_name', $numeric)->first();
        $section = DB::table('sections')->where('class_id', $class->id)->first();

        return [$class, $section];
    }

    private function admission(array $overrides = []): array
    {
        [$class, $section] = $this->classAndSection(1);

        return array_merge([
            'name' => 'Bilal Ahmed',
            'father_name' => 'Ahmed Raza',
            'gender' => 'Male',
            'date_of_birth' => '2016-02-10',
            'religion' => 'Islam',
            'phone' => '03001112233',
            'guardian_id' => 1,
            'guardian_relation' => 'Father',
            'class_id' => $class->id,
            'section_id' => $section->id,
            'gr_number' => '150',
            'date_of_admission' => '2025-10-20',
            'date_of_enrolled' => '2025-10-20',
            'receipt_no' => '77',
            'tuition_fee' => 3000,
            'late_fee' => 200,
            'discount' => 500,
            'additional_fees' => [
                ['name' => 'Transport', 'amount' => 1500, 'one_time' => false, 'active' => true],
                ['name' => 'Admission', 'amount' => 5000, 'one_time' => true, 'active' => false],
            ],
        ], $overrides);
    }

    public function test_admitting_a_student(): void
    {
        [$class, $section] = $this->classAndSection(1);
        $expectedGr = $class->prifix . $section->nick_name . '-150';

        $response = $this->as(['students.add', 'students.profile', 'fee.index'])
            ->postJson($this->tenantUrl('spa-api/v1/students'), $this->admission())
            ->assertCreated()
            ->assertJsonPath('data.gr_no', $expectedGr)
            ->assertJsonPath('data.active', true)
            ->assertJsonPath('data.fees.monthly_fee', '4000.00');

        $id = $response->json('data.id');
        // Total = tuition + active additional fees; net = total - discount.
        $this->assertDatabaseHas('students', ['id' => $id, 'total_amount' => 4500, 'net_amount' => 4000, 'discount' => 500, 'late_fee' => 200], 'tenant');
        $this->assertDatabaseHas('additional_fees', ['student_id' => $id, 'fee_name' => 'Admission', 'onetime' => 1, 'active' => 0], 'tenant');
        $session = DB::table('students')->where('id', $id)->value('session_id');
        $this->assertDatabaseHas('academic_session_history', ['student_id' => $id, 'academic_session_id' => $session, 'class_id' => $class->id], 'tenant');
    }

    public function test_gr_number_must_be_new_and_sections_must_belong_to_the_class(): void
    {
        $user = $this->userWithPermissions(['students.add', 'students.profile']);
        $this->actingAs($user)->postJson($this->tenantUrl('spa-api/v1/students'), $this->admission())->assertCreated();

        $this->actingAs($user)->postJson($this->tenantUrl('spa-api/v1/students'), $this->admission(['name' => 'Someone Else']))
            ->assertStatus(422)
            ->assertJsonPath('errors.gr_number.0', fn ($message) => str_contains($message, 'already used by Bilal Ahmed'));

        [, $otherSection] = $this->classAndSection(2);
        $this->actingAs($user)->postJson($this->tenantUrl('spa-api/v1/students'), $this->admission(['gr_number' => '151', 'section_id' => $otherSection->id]))
            ->assertStatus(422)->assertJsonValidationErrors('section_id');
    }

    public function test_admission_checks_dates_fees_and_permission(): void
    {
        $this->as(['students.index'])->postJson($this->tenantUrl('spa-api/v1/students'), $this->admission())->assertForbidden();

        $this->as(['students.add'])
            ->postJson($this->tenantUrl('spa-api/v1/students'), $this->admission([
                'date_of_admission' => '2025-12-01',
                'discount' => 9000,
                'gr_number' => '15/A',
                'additional_fees' => [['name' => 'Transport', 'amount' => 1], ['name' => 'transport', 'amount' => 2]],
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['date_of_admission', 'gr_number', 'additional_fees.1.name']);

        $this->as(['students.add'])
            ->postJson($this->tenantUrl('spa-api/v1/students'), $this->admission(['discount' => 9000]))
            ->assertStatus(422)->assertJsonValidationErrors('discount');
    }

    public function test_admission_stops_when_the_school_is_full(): void
    {
        $setCapacity = function (array $info) {
            foreach (array_filter([$this->tenant, tenancy()->tenant]) as $tenant) {
                $tenant->system_info = $info;
                $tenant->save();
            }
        };
        $original = $this->tenant->system_info;
        $setCapacity(array_replace_recursive($original, ['general' => ['student_capacity' => 4]]));

        try {
            $this->as(['students.add'])->getJson($this->tenantUrl('spa-api/v1/students/admission-info'))
                ->assertOk()->assertJsonPath('data.places_left', 0)->assertJsonPath('data.capacity', 4);

            $this->as(['students.add'])->postJson($this->tenantUrl('spa-api/v1/students'), $this->admission())
                ->assertStatus(409)->assertJsonPath('message', fn ($message) => str_contains($message, 'school is full'));
        } finally {
            $setCapacity($original);
        }
    }

    public function test_editing_keeps_the_gr_number_when_the_class_changes(): void
    {
        [$class2, $section2] = $this->classAndSection(2);
        $before = DB::table('students')->where('id', 1)->first();
        $payload = [
            'name' => 'Ali Tariq Khan', 'father_name' => $before->father_name, 'gender' => 'Male', 'date_of_birth' => $before->date_of_birth,
            'guardian_id' => $before->guardian_id, 'guardian_relation' => 'Father', 'gr_no' => $before->gr_no,
            'date_of_admission' => $before->date_of_admission, 'date_of_enrolled' => $before->date_of_enrolled,
            'class_id' => $class2->id, 'section_id' => $section2->id,
        ];

        // Without students.class_edit the class stays.
        $this->as(['students.profile', 'students.edit'])->putJson($this->tenantUrl('spa-api/v1/students/1'), $payload)
            ->assertOk()->assertJsonPath('data.name', 'Ali Tariq Khan')->assertJsonPath('data.class.id', $before->class_id);

        $editor = $this->userWithPermissions(['students.profile', 'students.edit', 'students.class_edit']);
        $this->actingAs($editor)->putJson($this->tenantUrl('spa-api/v1/students/1'), $payload)
            ->assertOk()->assertJsonPath('data.class.id', $class2->id)->assertJsonPath('data.gr_no', $before->gr_no);

        $this->assertDatabaseHas('academic_session_history', ['student_id' => 1, 'academic_session_id' => $editor->academic_session, 'class_id' => $class2->id], 'tenant');

        // Fee fields are ignored when editing.
        $this->actingAs($editor)->putJson($this->tenantUrl('spa-api/v1/students/1'), $payload + ['tuition_fee' => 1])->assertOk();
        $this->assertSame($before->tuition_fee, DB::table('students')->where('id', 1)->value('tuition_fee'));

        // Another student's GR number is refused.
        $other = DB::table('students')->where('id', 2)->value('gr_no');
        $this->actingAs($editor)->putJson($this->tenantUrl('spa-api/v1/students/1'), ['gr_no' => $other] + $payload)
            ->assertStatus(422)->assertJsonValidationErrors('gr_no');
    }

    public function test_photo_is_shrunk_and_can_be_removed(): void
    {
        $user = $this->userWithPermissions(['students.profile', 'students.edit', 'students.index']);

        $this->actingAs($user)
            ->post($this->tenantUrl('spa-api/v1/students/3/photo'), ['photo' => UploadedFile::fake()->image('big.png', 2000, 1500)], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.photo_url', fn ($url) => str_contains((string) $url, '/students/3/photo'));

        $file = StoredFile::query()->findOrFail(substr(DB::table('students')->where('id', 3)->value('image_dir'), strlen(FileStore::REF)));
        $this->assertSame(['demo', 'students', 3], [$file->tenant_id, $file->category, $file->owner_id]);
        [$width, $height] = getimagesizefromstring(Storage::disk('files')->get($file->path));
        $this->assertSame([800, 600], [$width, $height]);

        $this->actingAs($user)
            ->post($this->tenantUrl('spa-api/v1/students/3/photo'), ['photo' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonValidationErrors('photo');

        $this->actingAs($user)->deleteJson($this->tenantUrl('spa-api/v1/students/3/photo'))->assertOk()->assertJsonPath('data.photo_url', null);
        Storage::disk('files')->assertMissing($file->path);
    }

    public function test_guardian_lookup_and_quick_add(): void
    {
        $this->as([])->getJson($this->tenantUrl('spa-api/v1/lookups/guardians'))
            ->assertOk()->assertJsonPath('data.0.id', fn ($id) => is_int($id));

        $this->as(['students.add'])->postJson($this->tenantUrl('spa-api/v1/guardians'), ['name' => 'Usman Ghani'])->assertForbidden();

        $this->as(['guardian.add'])->postJson($this->tenantUrl('spa-api/v1/guardians'), ['name' => 'Usman Ghani', 'phone' => '03211234567', 'income' => 'lots'])
            ->assertStatus(422)->assertJsonValidationErrors('income');

        $this->as(['guardian.add'])->postJson($this->tenantUrl('spa-api/v1/guardians'), ['name' => 'Usman Ghani', 'phone' => '03211234567'])
            ->assertCreated()->assertJsonPath('data.name', 'Usman Ghani');
        $this->assertDatabaseHas('guardians', ['name' => 'Usman Ghani', 'phone' => '03211234567'], 'tenant');
    }
}
