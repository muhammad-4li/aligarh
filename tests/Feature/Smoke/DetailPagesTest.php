<?php

namespace Tests\Feature\Smoke;

use Illuminate\Support\Facades\DB;
use Tests\TenantTestCase;

/**
 * Profile, edit and print pages, opened for the records of the demo school.
 */
class DetailPagesTest extends TenantTestCase
{
    /** route name => table whose first row id is used for {id} */
    private const PAGES = [
        'students.profile' => 'students',
        'students.edit' => 'students',
        'students.interview.get' => 'students',
        'students.card' => 'students',
        'teacher.profile' => 'teachers',
        'teacher.edit' => 'teachers',
        'employee.profile' => 'employees',
        'employee.edit' => 'employees',
        'guardian.profile' => 'guardians',
        'guardian.edit' => 'guardians',
        'manage-classes.edit' => 'classes',
        'manage-sections.edit' => 'sections',
        'manage-subjects.edit' => 'subjects',
        'routines.edit' => 'routines',
        'exam.edit' => 'exams',
        'expense.edit' => 'expenses',
        'vendors.edit' => 'vendors',
        'items.edit' => 'items',
        'vouchers.edit' => 'vouchers',
        'vouchers.detail' => 'vouchers',
        'library.edit' => 'books',
        'fee.chalan.print' => 'invoice_master',
        'fee.invoice.print' => 'invoice_master',
        'roles.edit' => 'roles',
        'users.edit' => 'users',
    ];

    public function test_detail_pages_open_for_developer(): void
    {
        $this->actingAs($this->developer());
        $failures = [];

        foreach (self::PAGES as $name => $table) {
            // The Developer user and role (id 1) are hidden from the screens on purpose.
            $query = DB::table($table)->orderBy('id');
            $id = in_array($table, ['users', 'roles'], true)
                ? $query->where('id', '>', 1)->value('id')
                : $query->value('id');
            $this->assertNotNull($id, "Demo school has no rows in {$table}");

            $url = route($name, ['id' => $id], false);
            $response = $this->get($this->tenantUrl($url));

            if ($response->getStatusCode() !== 200) {
                $failures[] = sprintf('%s (%s) → %d %s', $name, $url, $response->getStatusCode(),
                    $response->exception ? $response->exception->getMessage() : '');
            }
        }

        $this->assertSame([], $failures, "Detail pages failing:\n" . implode("\n", $failures));
    }

    public function test_class_timetable_print_opens(): void
    {
        $this->actingAs($this->developer());
        $section = DB::table('sections')->orderBy('id')->first();

        $this->get($this->tenantUrl(route('routines.print', ['class' => $section->class_id, 'section' => $section->id], false)))
            ->assertOk();
    }
}
