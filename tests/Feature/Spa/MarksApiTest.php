<?php

namespace Tests\Feature\Spa;

use Illuminate\Support\Facades\DB;
use Tests\TenantTestCase;

/** Marks entry. Demo: active exam 1 "First Term Exam"; Class 1 has Ali Tariq (1) and Hamza Hussain (3) and subjects English (1), Mathematics (2), Urdu (3). */
class MarksApiTest extends TenantTestCase
{
    private function url(string $path): string
    {
        return $this->tenantUrl('spa-api/v1/' . $path);
    }

    private array $parts = [['name' => 'Theory', 'marks' => 60], ['name' => 'Oral', 'marks' => 40]];

    public function test_entering_marks_for_a_subject(): void
    {
        DB::connection('tenant')->table('subjects')->where('id', 2)->update(['default_attributes' => json_encode($this->parts)]);
        $user = $this->userWithPermissions(['manage-result.index', 'manage-result.make']);

        $this->actingAs($user)->getJson($this->url('exams/1/marks/2'))
            ->assertOk()
            ->assertJsonPath('data.saved', false)
            ->assertJsonPath('data.total_marks', 100)
            ->assertJsonPath('data.parts.1.name', 'Oral')
            ->assertJsonCount(2, 'data.students')
            ->assertJsonPath('data.students.0.marks', null);

        $this->actingAs($user)->putJson($this->url('exams/1/marks/2'), [
            'parts' => $this->parts,
            'students' => [
                ['id' => 1, 'marks' => [['marks' => 55, 'present' => true], ['marks' => 38.5, 'present' => true]]],
                ['id' => 3, 'marks' => [['marks' => null, 'present' => false], ['marks' => 30, 'present' => true]]],
            ],
        ])->assertOk()
            ->assertJsonPath('data.saved', true)
            ->assertJsonPath('data.students.0.total', 93.5)
            ->assertJsonPath('data.students.1.marks.0.present', false)
            ->assertJsonPath('data.students.1.total', 30);

        $this->actingAs($user)->getJson($this->url('exams/1/marks?class_id=1'))
            ->assertOk()
            ->assertJsonPath('data.students', 2)
            ->assertJsonPath('data.subjects.1.entered', 2)
            ->assertJsonPath('data.subjects.0.entered', 0)
            ->assertJsonPath('data.subjects.0.total_marks', 100);

        // Over the maximum; half filled; a student of another class.
        $this->actingAs($user)->putJson($this->url('exams/1/marks/2'), ['parts' => $this->parts, 'students' => [['id' => 1, 'marks' => [['marks' => 61, 'present' => true], ['marks' => 1, 'present' => true]]]]])
            ->assertStatus(422)->assertJsonValidationErrors('students.0.marks.0.marks');
        $this->actingAs($user)->putJson($this->url('exams/1/marks/2'), ['parts' => $this->parts, 'students' => [['id' => 1, 'marks' => [['marks' => 50, 'present' => true], ['marks' => null, 'present' => true]]]]])
            ->assertStatus(422)->assertJsonValidationErrors('students.0.marks');
        $this->actingAs($user)->putJson($this->url('exams/1/marks/2'), ['parts' => $this->parts, 'students' => [['id' => 2, 'marks' => [['marks' => 1, 'present' => true], ['marks' => 1, 'present' => true]]]]])
            ->assertStatus(422)->assertJsonValidationErrors('students.0.id');

        // Clearing a student's marks removes the result.
        $this->actingAs($user)->putJson($this->url('exams/1/marks/2'), ['parts' => $this->parts, 'students' => [['id' => 3, 'marks' => [['marks' => null, 'present' => true], ['marks' => null, 'present' => true]]]]])
            ->assertOk()->assertJsonPath('data.students.1.marks', null);
    }

    public function test_remarks_and_inactive_exams(): void
    {
        $user = $this->userWithPermissions(['manage-result.index', 'manage-result.make', 'manage-result.maketranscript']);
        $this->actingAs($user)->putJson($this->url('exams/1/marks/1'), [
            'parts' => [['name' => 'Marks', 'marks' => 100]],
            'students' => [['id' => 1, 'marks' => [['marks' => 80, 'present' => true]]]],
        ])->assertOk();

        $this->actingAs($user)->getJson($this->url('exams/1/remarks?class_id=1'))
            ->assertOk()->assertJsonCount(1, 'data.students')->assertJsonPath('data.students.0.percentage', 80);

        $this->actingAs($user)->putJson($this->url('exams/1/remarks'), ['class_id' => 1, 'remarks' => [['student_id' => 1, 'remarks' => 'Well done']]])
            ->assertOk()->assertJsonPath('data.students.0.remarks', 'Well done');
        $this->actingAs($user)->putJson($this->url('exams/1/remarks'), ['class_id' => 1, 'remarks' => [['student_id' => 3, 'remarks' => 'x']]])
            ->assertStatus(422)->assertJsonValidationErrors('remarks.0.student_id');

        DB::connection('tenant')->table('exams')->where('id', 1)->update(['active' => 0]);
        $this->actingAs($user)->getJson($this->url('exams/1/marks?class_id=1'))->assertNotFound();
    }
}
