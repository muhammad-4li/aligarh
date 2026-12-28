<?php

namespace Tests\Feature\Spa;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TenantTestCase;

/** GET /spa-api/v1/students for the demo school (4 students in session 1). */
class StudentListApiTest extends TenantTestCase
{
    private function list(array $query = [], array $permissions = ['students.index'])
    {
        return $this->actingAs($this->userWithPermissions($permissions))
            ->getJson($this->tenantUrl('spa-api/v1/students?' . http_build_query($query)));
    }

    public function test_lists_studying_students_of_the_session_by_name(): void
    {
        $this->list()
            ->assertOk()
            ->assertJsonPath('meta.total', 4)
            ->assertJsonPath('data.0.name', 'Ali Tariq')
            ->assertJsonPath('data.0.class.name', 'Class 1')
            ->assertJsonPath('data.0.section.name', 'A')
            ->assertJsonPath('data.0.guardian.id', 1)
            ->assertJsonPath('data.0.date_of_admission', fn ($date) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1)
            ->assertJsonMissingPath('data.0.fee_status');
    }

    public function test_search_filters_and_sort(): void
    {
        $this->list(['search' => 'hussain'])->assertJsonPath('meta.total', 2);
        $this->list(['search' => 'GR-102'])->assertJsonPath('data.0.name', 'Sara Tariq');
        $this->list(['filter' => ['class_id' => 2]])->assertJsonPath('meta.total', 2);
        $this->list(['filter' => ['gender' => 'Female']])->assertJsonPath('data.1.name', 'Zainab Hussain');

        $names = collect($this->list(['sort' => '-name'])->json('data'))->pluck('name')->all();
        $this->assertSame(['Zainab Hussain', 'Sara Tariq', 'Hamza Hussain', 'Ali Tariq'], $names);
    }

    /** @return list<string> first names, by name */
    private function names(array $filter, array $permissions = ['students.index', 'fee.index']): array
    {
        return collect($this->list(['filter' => $filter], $permissions)->assertOk()->json('data'))->map(fn ($row) => strtok($row['name'], ' '))->all();
    }

    public function test_filters_by_admission_age_and_missing_details(): void
    {
        $student = fn (int $id, array $values) => DB::table('students')->where('id', $id)->update($values);
        foreach ([1 => '2019-10-20', 2 => '2019-10-21', 3 => '2017-10-20', 4 => '2015-01-01'] as $id => $born) {
            $student($id, ['date_of_birth' => $born, 'date_of_admission' => '2025-04-01', 'phone' => '03001234567', 'image_dir' => 'students/1.png']);
        }
        $name = DB::table('students')->pluck('name', 'id')->map(fn ($name) => strtok($name, ' '));
        $sorted = fn (int ...$ids) => $name->only($ids)->sort()->values()->all();

        // Today is 20 Oct 2025: student 1 turned 6 today, student 2 turns 6 tomorrow, student 3 is 8.
        $this->assertSame($sorted(1, 3, 4), $this->names(['age_from' => '6']));
        $this->assertSame($sorted(1, 2), $this->names(['age_to' => '7']));
        $this->assertSame($sorted(1, 3), $this->names(['age_from' => '6', 'age_to' => '8']));

        $student(2, ['date_of_admission' => '2025-05-15']);
        $this->assertSame($sorted(2), $this->names(['admitted_from' => '2025-05-01', 'admitted_to' => '2025-05-15']));

        $student(3, ['phone' => null]);
        $student(4, ['phone' => '', 'image_dir' => null]);
        $this->assertSame($sorted(3, 4), $this->names(['missing' => 'phone']));
        $this->assertSame($sorted(4), $this->names(['missing' => 'photo']));

        // A link that makes no sense shows the whole list.
        $this->assertCount(4, $this->names(['age_from' => 'six', 'missing' => 'shoes', 'admitted_from' => '2025-02-31', 'fee' => 'odd', 'age_to' => ['x']]));
    }

    public function test_fee_filters_follow_the_latest_invoice_and_need_the_fee_permission(): void
    {
        $this->assertSame(['Ali'], $this->names(['fee' => 'unpaid']));
        $this->assertSame([], $this->names(['fee' => 'paid']));
        $this->assertCount(3, $this->names(['fee' => 'none']));

        DB::table('invoice_master')->where('id', 2)->update(['paid_amount' => 3000]);
        $this->assertSame([], $this->names(['fee' => 'unpaid']));
        $this->assertSame(['Ali'], $this->names(['fee' => 'paid']));

        DB::table('students')->update(['discount' => 0]);
        DB::table('students')->where('id', 2)->update(['discount' => 500]);
        $this->assertCount(1, $this->names(['discount' => '1']));
        $this->assertCount(3, $this->names(['discount' => '0']));

        // Without the fee permission these would give fees away, so they do nothing.
        $this->assertCount(4, $this->names(['discount' => '1'], ['students.index']));
        $this->assertCount(4, $this->names(['fee' => 'paid'], ['students.index']));
    }

    public function test_students_who_left_are_shown_only_when_asked(): void
    {
        DB::table('students')->where('id', 4)->update(['active' => 0, 'date_of_leaving' => '2025-09-30']);

        $this->list()->assertJsonPath('meta.total', 3);
        $this->list(['filter' => ['active' => '0']])
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.active', false);
    }

    public function test_only_students_of_the_users_session(): void
    {
        $session = DB::table('academic_sessions')->insertGetId(['title' => '2026-2027', 'start' => '2026-04-01', 'end' => '2027-03-31']);
        DB::table('academic_session_history')->insert(['student_id' => 1, 'academic_session_id' => $session, 'class_id' => 2]);

        $user = $this->userWithPermissions(['students.index'], ['academic_session' => $session, 'allow_session' => [(string) $session]]);

        $this->actingAs($user)->getJson($this->tenantUrl('spa-api/v1/students'))
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.class.name', 'Class 2')
            // Section belongs to the current class (Class 1), so it is not shown for Class 2.
            ->assertJsonPath('data.0.section', null);
    }

    public function test_fee_status_only_for_users_who_see_fees(): void
    {
        $rows = collect($this->list([], ['students.index', 'fee.index'])->json('data'))->keyBy('name');

        $this->assertSame('unpaid', $rows['Ali Tariq']['fee_status']); // latest invoice (May) unpaid
        $this->assertSame('none', $rows['Sara Tariq']['fee_status']);
    }

    public function test_needs_the_students_permission(): void
    {
        $this->list([], ['dashboard'])->assertForbidden();
    }

    public function test_photo_is_served_through_the_api(): void
    {
        Storage::put('students/1.png', UploadedFile::fake()->image('a.png')->getContent());
        DB::table('students')->where('id', 1)->update(['image_dir' => 'students/1.png']);

        $url = $this->list()->json('data.0.photo_url');
        $this->assertStringEndsWith('/spa-api/v1/students/1/photo', $url);

        $this->actingAs($this->userWithPermissions(['students.index']))
            ->get($this->tenantUrl('spa-api/v1/students/1/photo'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $this->actingAs($this->userWithPermissions(['students.index']))
            ->getJson($this->tenantUrl('spa-api/v1/students/2/photo'))
            ->assertNotFound();

        Storage::delete('students/1.png');
    }

    public function test_class_options_with_sections(): void
    {
        $this->actingAs($this->userWithPermissions([]))
            ->getJson($this->tenantUrl('spa-api/v1/lookups/classes'))
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Class 1')
            ->assertJsonPath('data.0.sections.0.name', 'A');
    }
}
