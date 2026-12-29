<?php

namespace Tests\Feature\Spa;

use Illuminate\Support\Facades\DB;
use Tests\TenantTestCase;

/** Copying subjects to another class, and a section's timetable to another section. */
class CopyApiTest extends TenantTestCase
{
    public function test_subjects_are_copied_once(): void
    {
        $this->actingAs($this->userWithPermissions(['manage-subjects.add']));
        $to = DB::table('classes')->insertGetId(['name' => 'Class 9', 'numeric_name' => 9, 'prifix' => 'C9', 'created_by' => 1]);
        DB::table('subjects')->where('id', 2)->update(['teacher_id' => 1, 'examinable' => 1, 'default_attributes' => json_encode([['name' => 'Theory', 'marks' => 60], ['name' => 'Oral', 'marks' => 40]])]);
        $copy = fn (array $more) => $this->postJson($this->tenantUrl('spa-api/v1/subjects/copy'), $more + ['from_class_id' => 1, 'to_class_id' => $to, 'subject_ids' => [1, 2], 'teachers' => false]);

        $copy(['subject_ids' => [2], 'teachers' => true])->assertCreated()->assertJsonPath('data.made', 1);
        $copy([])->assertCreated()->assertJsonPath('data.made', 1)->assertJsonPath('data.skipped.0', 'Mathematics: the class already has it.');
        $maths = DB::table('subjects')->where(['class_id' => $to, 'name' => 'Mathematics'])->first();
        $this->assertSame([1, 60], [(int) $maths->teacher_id, json_decode($maths->default_attributes, true)[0]['marks']]);
        $this->assertNull(DB::table('subjects')->where(['class_id' => $to, 'name' => 'English'])->value('teacher_id'));

        $copy(['to_class_id' => 1])->assertUnprocessable();
        $copy(['from_class_id' => 2])->assertUnprocessable();
        $this->actingAs($this->userWithPermissions(['manage-subjects.index']));
        $copy([])->assertForbidden();
    }

    public function test_a_week_is_copied_without_teachers_and_without_overlaps(): void
    {
        $this->actingAs($this->userWithPermissions(['routines.add']));
        DB::table('routines')->delete();
        $from = DB::table('sections')->where('class_id', 1)->value('id');
        $to = DB::table('sections')->insertGetId(['class_id' => 1, 'name' => 'Z', 'nick_name' => 'Z', 'capacity' => 30, 'created_by' => 1]);
        $period = fn (int $section, int $subject, string $day, string $start, string $end) => DB::table('routines')->insert(['class_id' => 1, 'section_id' => $section, 'subject_id' => $subject, 'teacher_id' => 1, 'day' => $day, 'from_time' => $start, 'to_time' => $end, 'created_by' => 1]);
        $period($from, 1, 'Monday', '8:00 AM', '8:40 AM');
        $period($from, 2, 'Monday', '8:40 AM', '9:20 AM');
        $period($from, 2, 'Tuesday', '8:00 AM', '8:40 AM');
        $period($to, 3, 'Monday', '8:30 AM', '8:40 AM');
        $copy = fn (int $a, int $b) => $this->postJson($this->tenantUrl('spa-api/v1/timetable/copy'), ['from_section_id' => $a, 'to_section_id' => $b]);

        $copy($from, $to)->assertCreated()->assertJsonPath('data.made', 2)->assertJsonPath('data.skipped', ['Monday 8:00 AM, English: Urdu is there already.']);
        $this->assertDatabaseHas('routines', ['section_id' => $to, 'subject_id' => 2, 'day' => 'Tuesday', 'from_time' => '8:00 AM', 'to_time' => '8:40 AM', 'teacher_id' => 0], 'tenant');
        $copy($from, $to)->assertCreated()->assertJsonPath('data.made', 0);

        // Another class: by the subject's name there.
        $other = DB::table('sections')->where('class_id', 2)->value('id');
        DB::table('subjects')->where('class_id', 2)->delete();
        $maths = DB::table('subjects')->insertGetId(['class_id' => 2, 'name' => 'mathematics', 'book' => 'None', 'created_by' => 1]);
        $copy($from, $other)->assertCreated()->assertJsonPath('data.made', 2)->assertJsonPath('data.skipped.0', 'Monday 8:00 AM, English: the class has no such subject.');
        $this->assertSame(2, DB::table('routines')->where(['section_id' => $other, 'subject_id' => $maths])->count());

        DB::table('routines')->where('section_id', $from)->delete();
        $copy($from, $to)->assertUnprocessable();
        $copy($to, $to)->assertUnprocessable();
    }
}
