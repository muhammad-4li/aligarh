<?php

namespace Tests\Feature\Spa;

use Illuminate\Support\Facades\DB;
use Tests\TenantTestCase;

/** Classes, sections, subjects, academic sessions and exam grades (demo school: Class 1 and Class 2, each with section A). */
class AcademicsApiTest extends TenantTestCase
{
    private function as(array $permissions)
    {
        return $this->actingAs($this->userWithPermissions($permissions));
    }

    public function test_classes_with_sections_and_counts(): void
    {
        $this->as(['manage-classes.index'])->getJson($this->tenantUrl('spa-api/v1/classes'))
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Class 1')
            ->assertJsonPath('data.0.gr_prefix', 'C1')
            ->assertJsonPath('data.0.studying', 2)
            ->assertJsonPath('data.0.subjects', 3)
            ->assertJsonPath('data.0.sections.0.studying', 2);

        $this->as(['students.index'])->getJson($this->tenantUrl('spa-api/v1/classes'))->assertForbidden();
    }

    public function test_adding_a_class_adds_section_a_and_a_new_prefix_keeps_old_gr_numbers(): void
    {
        $user = $this->userWithPermissions(['manage-classes.index', 'manage-classes.add', 'manage-classes.edit']);
        $this->actingAs($user)->postJson($this->tenantUrl('spa-api/v1/classes'), ['name' => 'Class 3', 'numeric_name' => 3, 'gr_prefix' => 'C3'])
            ->assertCreated()
            ->assertJsonPath('data.sections.0.nick_name', 'A');

        $this->actingAs($user)->postJson($this->tenantUrl('spa-api/v1/classes'), ['name' => 'Class 3', 'numeric_name' => 3, 'gr_prefix' => 'C-3'])
            ->assertStatus(422)->assertJsonValidationErrors(['name', 'gr_prefix']);

        $class1 = DB::table('classes')->where('name', 'Class 1')->first();
        $before = DB::table('students')->where('class_id', $class1->id)->pluck('gr_no', 'id')->all();
        $this->actingAs($user)->putJson($this->tenantUrl("spa-api/v1/classes/{$class1->id}"), ['name' => 'Class One', 'numeric_name' => 1, 'gr_prefix' => 'ONE'])
            ->assertOk()->assertJsonPath('data.gr_prefix', 'ONE');
        $this->assertSame($before, DB::table('students')->where('class_id', $class1->id)->pluck('gr_no', 'id')->all());
    }

    public function test_sections_have_unique_short_names_and_do_not_move_with_students(): void
    {
        $class1 = DB::table('classes')->where('name', 'Class 1')->value('id');
        $class2 = DB::table('classes')->where('name', 'Class 2')->value('id');
        $user = $this->userWithPermissions(['manage-sections.index', 'manage-sections.add', 'manage-sections.edit']);

        $id = $this->actingAs($user)->postJson($this->tenantUrl('spa-api/v1/sections'), ['class_id' => $class1, 'name' => 'Section B', 'nick_name' => 'B', 'capacity' => 30])
            ->assertCreated()->assertJsonPath('data.studying', 0)->json('data.id');
        $this->actingAs($user)->postJson($this->tenantUrl('spa-api/v1/sections'), ['class_id' => $class1, 'name' => 'Section Bee', 'nick_name' => 'B', 'capacity' => 30])
            ->assertStatus(422)->assertJsonValidationErrors('nick_name');

        // An empty section may move; one with students may not.
        $this->actingAs($user)->putJson($this->tenantUrl("spa-api/v1/sections/{$id}"), ['class_id' => $class2, 'name' => 'Section B', 'nick_name' => 'B', 'capacity' => 25])->assertOk();
        $withStudents = DB::table('sections')->where('class_id', $class1)->where('nick_name', '!=', 'B')->value('id');
        $section = DB::table('sections')->find($withStudents);
        $this->actingAs($user)->putJson($this->tenantUrl("spa-api/v1/sections/{$withStudents}"), ['class_id' => $class2, 'name' => $section->name . ' moved', 'nick_name' => 'Z', 'capacity' => 30])
            ->assertStatus(422)->assertJsonValidationErrors('class_id');
    }

    public function test_subjects_with_mark_parts(): void
    {
        $class1 = DB::table('classes')->where('name', 'Class 1')->value('id');
        $user = $this->userWithPermissions(['manage-subjects.index', 'manage-subjects.add', 'manage-subjects.edit']);

        $id = $this->actingAs($user)->postJson($this->tenantUrl('spa-api/v1/subjects'), [
            'class_id' => $class1, 'name' => 'Science', 'book' => 'Science 1', 'examinable' => true,
            'mark_parts' => [['name' => 'Theory', 'marks' => 75], ['name' => 'Practical', 'marks' => 25]],
        ])->assertCreated()->assertJsonPath('data.mark_parts.1.marks', 25)->json('data.id');

        $this->actingAs($user)->putJson($this->tenantUrl("spa-api/v1/subjects/{$id}"), [
            'class_id' => $class1, 'name' => 'Science', 'book' => 'Science 1', 'examinable' => false, 'mark_parts' => [['name' => 'Theory', 'marks' => 75]],
        ])->assertOk()->assertJsonPath('data.mark_parts', []);

        $this->actingAs($user)->getJson($this->tenantUrl("spa-api/v1/subjects?filter[class_id]={$class1}"))
            ->assertOk()->assertJsonCount(4, 'data');

        $this->actingAs($user)->postJson($this->tenantUrl('spa-api/v1/subjects'), ['class_id' => $class1, 'name' => 'Science', 'book' => 'x', 'examinable' => true])
            ->assertStatus(422)->assertJsonValidationErrors('name');

        // From the timetable: the demo has one Monday period of the class's first subject.
        $period = DB::table('routines')->first();
        $subjects = collect($this->actingAs($user)->getJson($this->tenantUrl("spa-api/v1/subjects?filter[class_id]={$period->class_id}"))->json('data'))->keyBy('id');
        $this->assertSame(1, $subjects[$period->subject_id]['periods_per_week']);
        $this->assertSame([[
            'section' => ['id' => (int) $period->section_id, 'name' => DB::table('sections')->where('id', $period->section_id)->value('name')],
            'teacher' => ['id' => (int) $period->teacher_id, 'name' => DB::table('teachers')->where('id', $period->teacher_id)->value('name')],
            'periods' => 1,
        ]], $subjects[$period->subject_id]['sections']);
        $this->assertSame(0, $subjects[$id]['periods_per_week']);
    }

    public function test_academic_sessions_are_for_developers_only(): void
    {
        $this->as(['dashboard'])->getJson($this->tenantUrl('spa-api/v1/academic-sessions'))->assertForbidden();

        $developer = $this->developer();
        $this->actingAs($developer)->getJson($this->tenantUrl('spa-api/v1/academic-sessions'))->assertOk()->assertJsonPath('data.0.title', fn ($title) => is_string($title));

        $this->actingAs($developer)->postJson($this->tenantUrl('spa-api/v1/academic-sessions'), ['start' => '2025-06-01', 'end' => '2026-05-31'])
            ->assertStatus(422)->assertJsonValidationErrors('start');
        $this->actingAs($developer)->postJson($this->tenantUrl('spa-api/v1/academic-sessions'), ['start' => '2026-04-01', 'end' => '2027-03-31'])
            ->assertCreated()->assertJsonPath('data.title', '2026-2027');
    }

    public function test_grades_are_replaced_and_may_not_overlap(): void
    {
        $user = $this->userWithPermissions(['exam-grades.index', 'exam-grades.update']);
        $grades = [
            ['from_percent' => 80, 'to_percent' => 100, 'grade' => 'A+', 'name' => 'Excellent'],
            ['from_percent' => 60, 'to_percent' => 79.99, 'grade' => 'A', 'name' => 'Very good'],
            ['from_percent' => 0, 'to_percent' => 59.99, 'grade' => 'B', 'name' => 'Good'],
        ];
        $this->actingAs($user)->putJson($this->tenantUrl('spa-api/v1/grades'), ['grades' => $grades])
            ->assertOk()->assertJsonCount(3, 'data')->assertJsonPath('data.0.grade', 'A+');

        $grades[1]['to_percent'] = 85;
        $this->actingAs($user)->putJson($this->tenantUrl('spa-api/v1/grades'), ['grades' => $grades])
            ->assertStatus(422)->assertJsonValidationErrors('grades.0.from_percent');

        $this->as(['exam-grades.index'])->putJson($this->tenantUrl('spa-api/v1/grades'), ['grades' => $grades])->assertForbidden();
    }
}
