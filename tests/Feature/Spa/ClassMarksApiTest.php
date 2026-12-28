<?php

namespace Tests\Feature\Spa;

use Illuminate\Support\Facades\DB;
use Tests\TenantTestCase;

/** The whole-class marks grid. Demo: exam 1; Class 1 has Ali Tariq (1) and Hamza Hussain (3); subjects English (1), Mathematics (2), Urdu (3). */
class ClassMarksApiTest extends TenantTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        DB::table('subjects')->where('id', 2)->update(['default_attributes' => json_encode([['name' => 'Theory', 'marks' => 60], ['name' => 'Oral', 'marks' => 40]])]);
        $this->actingAs($this->userWithPermissions(['manage-result.make']));
    }

    /** @param array<string, array{0: string, 1: string}> $cells "row|column" => [from, to] */
    private function save(array $cells)
    {
        $changes = [];
        foreach ($cells as $key => [$from, $to]) {
            [$row, $column] = explode('|', $key);
            $changes[] = ['row' => (int) $row, 'column' => $column, 'from' => $from, 'to' => $to];
        }

        return $this->putJson($this->tenantUrl('spa-api/v1/exams/1/classes/1/marks'), ['changes' => $changes]);
    }

    private function cells(int $student): array
    {
        return collect($this->getJson($this->tenantUrl('spa-api/v1/exams/1/classes/1/marks'))->assertOk()->json('data.students'))->firstWhere('id', $student)['cells'];
    }

    public function test_marks_of_several_subjects_are_saved_together_and_empty_ones_stay_empty(): void
    {
        $this->assertSame(['1:Marks' => '', '2:Theory' => '', '2:Oral' => '', '3:Marks' => ''], $this->cells(1));

        $this->save(['1|1:Marks' => ['', '75.5'], '1|2:Theory' => ['', '50'], '1|2:Oral' => ['', 'a'], '3|1:Marks' => ['', '0']])->assertOk();

        $this->assertSame(['1:Marks' => '75.5', '2:Theory' => '50', '2:Oral' => 'A', '3:Marks' => ''], $this->cells(1));
        // A typed 0 is a mark; an empty cell is not.
        $this->assertSame(['1:Marks' => '0', '2:Theory' => '', '2:Oral' => '', '3:Marks' => ''], $this->cells(3));
        $this->assertSame(3, DB::table('student_results')->where('exam_id', 1)->count());

        // The one-subject sheet shows the same.
        $this->getJson($this->tenantUrl('spa-api/v1/exams/1/marks/2'))
            ->assertJsonPath('data.students.0.total', 50)->assertJsonPath('data.students.0.marks.1.present', false);

        // Changing one part keeps the other; clearing all parts removes the result.
        $this->save(['1|2:Oral' => ['A', '35']])->assertOk();
        $this->assertSame('50', $this->cells(1)['2:Theory']);
        $this->save(['1|2:Theory' => ['50', ''], '1|2:Oral' => ['35', '']])->assertOk();
        $this->assertDatabaseMissing('student_results', ['exam_id' => 1, 'student_id' => 1, 'subject_id' => 2], 'tenant');
    }

    public function test_wrong_marks_are_named_by_cell_and_nothing_is_saved(): void
    {
        $this->save(['1|1:Marks' => ['', '80'], '1|2:Theory' => ['', '61'], '3|2:Theory' => ['', '40'], '3|1:Marks' => ['', '8o'], '2|1:Marks' => ['', '10'], '1|9:Marks' => ['', '5']])
            ->assertUnprocessable()
            ->assertJsonPath('errors.1|2:Theory.0', 'Out of 60.')
            ->assertJsonPath('errors.1|2:Oral.0', 'Enter every part, or A for absent.')
            ->assertJsonPath('errors.3|2:Oral.0', 'Enter every part, or A for absent.')
            ->assertJsonPath('errors.3|1:Marks.0', 'Enter a number, or A for absent.')
            // Sara is in Class 2; there is no subject 9.
            ->assertJsonStructure(['errors' => ['2|1:Marks', '1|9:Marks']]);
        $this->assertSame(0, DB::table('student_results')->where('exam_id', 1)->count());
    }

    public function test_marks_someone_else_changed_are_not_overwritten(): void
    {
        $this->save(['1|1:Marks' => ['', '70']])->assertOk();

        // This user still sees an empty cell.
        $this->save(['1|1:Marks' => ['', '55'], '3|1:Marks' => ['', '60']])->assertStatus(409)->assertJsonPath('message', fn ($text) => str_contains($text, 'Someone else changed'));
        $this->assertSame('70', $this->cells(1)['1:Marks']);
        $this->assertSame('', $this->cells(3)['1:Marks']);

        // Having seen the 70 they may change it, and typing the same mark is no conflict.
        $this->save(['1|1:Marks' => ['70', '55']])->assertOk();
        $this->save(['1|1:Marks' => ['', '55']])->assertOk();
    }

    public function test_needs_permission_and_an_active_exam(): void
    {
        DB::table('exams')->where('id', 1)->update(['active' => 0]);
        $this->getJson($this->tenantUrl('spa-api/v1/exams/1/classes/1/marks'))->assertNotFound();
        $this->actingAs($this->userWithPermissions(['manage-result.index']));
        $this->getJson($this->tenantUrl('spa-api/v1/exams/1/classes/1/marks'))->assertForbidden();
    }
}
