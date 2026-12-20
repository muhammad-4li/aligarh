<?php

namespace Tests\Feature\Spa;

use Illuminate\Support\Facades\DB;
use Tests\TenantTestCase;

/** Timetable. Demo: Class 1 section A has English with Ayesha Siddiqui on Monday 08:00 to 08:40. */
class TimetableApiTest extends TenantTestCase
{
    private function url(string $path): string
    {
        return $this->tenantUrl('spa-api/v1/' . $path);
    }

    public function test_class_and_teacher_week(): void
    {
        DB::connection('tenant')->table('routines')->insert([
            'class_id' => 1, 'section_id' => 1, 'subject_id' => 2, 'teacher_id' => 1, 'day' => 'Thrusday',
            'from_time' => '9:00 AM', 'to_time' => '9:40 AM', 'created_by' => 1,
        ]);
        $user = $this->userWithPermissions(['routines.index']);

        $this->actingAs($user)->getJson($this->url('timetable?class_id=1'))
            ->assertOk()
            ->assertJsonPath('data.class.name', 'Class 1')
            ->assertJsonCount(3, 'data.subjects')
            ->assertJsonPath('data.sections.0.periods.0.day', 'Monday')
            ->assertJsonPath('data.sections.0.periods.0.from_time', '08:00')
            ->assertJsonPath('data.sections.0.periods.0.subject.name', 'English')
            ->assertJsonPath('data.sections.0.periods.1.day', 'Thursday')
            ->assertJsonPath('data.sections.0.periods.1.from_time', '09:00');

        $this->actingAs($user)->getJson($this->url('timetable/teachers/1'))
            ->assertOk()
            ->assertJsonCount(2, 'data.periods')
            ->assertJsonPath('data.periods.0.class.name', 'Class 1');

        $this->actingAs($this->userWithPermissions(['students.index']))->getJson($this->url('timetable?class_id=1'))->assertForbidden();
    }

    public function test_adding_and_changing_periods_without_clashes(): void
    {
        $user = $this->userWithPermissions(['routines.index', 'routines.add', 'routines.edit', 'routines.delete']);
        $period = ['class_id' => 1, 'section_id' => 1, 'subject_id' => 2, 'teacher_id' => 1, 'day' => 'Monday', 'from_time' => '08:40', 'to_time' => '09:20'];

        $id = $this->actingAs($user)->postJson($this->url('timetable/periods'), $period)
            ->assertCreated()
            ->assertJsonPath('data.subject.name', 'Mathematics')
            ->assertJsonPath('data.from_time', '08:40')
            ->json('data.id');
        $this->assertDatabaseHas('routines', ['id' => $id, 'from_time' => '8:40 AM', 'to_time' => '9:20 AM', 'created_by' => $user->id], 'tenant');

        // Same section, overlapping time; a teacher in two places; a subject of another class; ending before starting.
        $this->actingAs($user)->postJson($this->url('timetable/periods'), [...$period, 'from_time' => '08:30', 'to_time' => '08:50', 'teacher_id' => null])
            ->assertStatus(422)->assertJsonValidationErrors('from_time');
        $this->actingAs($user)->postJson($this->url('timetable/periods'), [...$period, 'class_id' => 2, 'section_id' => 2, 'subject_id' => 5, 'from_time' => '09:00', 'to_time' => '09:30'])
            ->assertStatus(422)->assertJsonValidationErrors('teacher_id');
        $this->actingAs($user)->postJson($this->url('timetable/periods'), [...$period, 'subject_id' => 5, 'day' => 'Tuesday'])
            ->assertStatus(422)->assertJsonValidationErrors('subject_id');
        $this->actingAs($user)->postJson($this->url('timetable/periods'), [...$period, 'day' => 'Tuesday', 'from_time' => '10:00', 'to_time' => '09:00'])
            ->assertStatus(422)->assertJsonValidationErrors('to_time');

        // Moving a period over its own old time is fine.
        $this->actingAs($user)->putJson($this->url("timetable/periods/{$id}"), [...$period, 'from_time' => '08:45', 'to_time' => '09:25', 'teacher_id' => null])
            ->assertOk()->assertJsonPath('data.teacher', null)->assertJsonPath('data.to_time', '09:25');

        $this->actingAs($user)->deleteJson($this->url("timetable/periods/{$id}"))->assertNoContent();
        $this->assertDatabaseMissing('routines', ['id' => $id], 'tenant');
    }
}
