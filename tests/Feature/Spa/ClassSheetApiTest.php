<?php

namespace Tests\Feature\Spa;

use Illuminate\Support\Facades\DB;
use Tests\TenantTestCase;

/** A class's fees and details on one sheet. Demo: Class 1 has Ali Tariq (1) and Hamza Hussain (3); Sara (2) is in Class 2. */
class ClassSheetApiTest extends TenantTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->userWithPermissions(['fee.update', 'students.edit']));
    }

    private function save(string $sheet, array $cells)
    {
        $changes = [];
        foreach ($cells as $key => [$from, $to]) {
            [$row, $column] = explode('|', $key);
            $changes[] = ['row' => (int) $row, 'column' => $column, 'from' => $from, 'to' => $to];
        }

        return $this->putJson($this->tenantUrl("spa-api/v1/classes/1/{$sheet}-sheet"), ['changes' => $changes]);
    }

    private function cells(string $sheet, int $student): array
    {
        return collect($this->getJson($this->tenantUrl("spa-api/v1/classes/1/{$sheet}-sheet"))->assertOk()->json('data.students'))->firstWhere('id', $student)['cells'];
    }

    public function test_fees_are_saved_with_their_totals(): void
    {
        DB::table('additional_fees')->where('student_id', 1)->delete();
        DB::table('additional_fees')->insert([
            ['student_id' => 1, 'fee_name' => 'Computer', 'amount' => 300, 'onetime' => 0, 'active' => 1],
            ['student_id' => 1, 'fee_name' => 'Old', 'amount' => 900, 'onetime' => 0, 'active' => 0],
        ]);
        DB::table('students')->where('id', 1)->update(['tuition_fee' => 3000, 'discount' => 0, 'late_fee' => 200]);
        $this->assertSame(['tuition_fee' => '3000', 'discount' => '0', 'late_fee' => '200', 'other_fees' => '300'], $this->cells('fee', 1));

        $hamza = $this->cells('fee', 3);
        $this->save('fee', ['1|tuition_fee' => ['3000', '3500'], '1|discount' => ['0', '500'], '3|late_fee' => [$hamza['late_fee'], '250']])->assertOk();
        $this->assertDatabaseHas('students', ['id' => 1, 'tuition_fee' => 3500, 'discount' => 500, 'late_fee' => 200, 'total_amount' => 3800, 'net_amount' => 3300], 'tenant');
        $this->assertSame('250', $this->cells('fee', 3)['late_fee']);
        // An invoice already made keeps its amount.
        $this->assertDatabaseHas('invoice_master', ['id' => 2, 'net_amount' => 3000], 'tenant');
    }

    public function test_wrong_fees_save_nothing(): void
    {
        DB::table('students')->where('id', 1)->update(['tuition_fee' => 3000, 'discount' => 0]);
        $errors = $this->save('fee', ['1|late_fee' => [$this->cells('fee', 1)['late_fee'], '999'], '3|tuition_fee' => [$this->cells('fee', 3)['tuition_fee'], ''], '3|discount' => [$this->cells('fee', 3)['discount'], '1.5']])
            ->assertUnprocessable()->json('errors');
        $this->assertSame(['3|tuition_fee', '3|discount'], array_keys($errors));
        $this->save('fee', ['1|discount' => ['0', '99999']])->assertUnprocessable()->assertJsonPath('errors.1|discount.0', 'More than the monthly total.');
        $this->save('fee', ['1|tuition_fee' => ['2900', '100']])->assertStatus(409);
        $this->save('fee', ['2|tuition_fee' => ['0', '100']])->assertUnprocessable();
        $this->save('fee', ['1|other_fees' => ['0', '100']])->assertUnprocessable();
        $this->assertDatabaseHas('students', ['id' => 1, 'tuition_fee' => 3000], 'tenant');
        $this->assertNotSame('999', $this->cells('fee', 1)['late_fee']);
    }

    public function test_details_follow_the_student_form_rules(): void
    {
        // An old record without a father's name does not stop other changes.
        DB::table('students')->where('id', 1)->update(['father_name' => '', 'phone' => '', 'date_of_birth' => '2015-03-09', 'date_of_admission' => '2025-04-05']);
        $this->save('detail', ['1|phone' => ['', '03001234567'], '1|date_of_birth' => ['2015-03-09', '2015-09-03']])->assertOk();
        $this->assertDatabaseHas('students', ['id' => 1, 'phone' => '03001234567', 'date_of_birth' => '2015-09-03'], 'tenant');

        $errors = $this->save('detail', ['1|gender' => ['Male', 'Boy'], '3|father_name' => [$this->cells('detail', 3)['father_name'], '']])->assertUnprocessable()->json('errors');
        $this->assertSame(['1|gender', '3|father_name'], array_keys($errors));
        $this->save('detail', ['1|date_of_birth' => ['2015-09-03', '2025-05-01']])->assertUnprocessable()->assertJsonPath('errors.1|date_of_birth.0', 'Must be before the admission date.');
        $this->save('detail', ['1|phone' => ['03001234567', '']])->assertOk();
        $this->assertSame('', $this->cells('detail', 1)['phone']);
    }

    public function test_each_sheet_needs_its_permission(): void
    {
        $this->actingAs($this->userWithPermissions(['students.edit']));
        $this->getJson($this->tenantUrl('spa-api/v1/classes/1/fee-sheet'))->assertForbidden();
        $this->actingAs($this->userWithPermissions(['fee.update']));
        $this->getJson($this->tenantUrl('spa-api/v1/classes/1/detail-sheet'))->assertForbidden();
        $this->getJson($this->tenantUrl('spa-api/v1/classes/999/fee-sheet'))->assertNotFound();
    }
}
