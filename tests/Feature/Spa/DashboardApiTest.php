<?php

namespace Tests\Feature\Spa;

use Illuminate\Support\Facades\DB;
use Tests\TenantTestCase;

/** GET /spa-api/v1/dashboard on the demo school (today is 2025-10-20, session Apr 2025 – Mar 2026). */
class DashboardApiTest extends TenantTestCase
{
    private const PARTS = ['dashboard', 'dashboard.top_content', 'dashboard.timeline', 'dashboard.monthly_attendance', 'dashboard.fee_Collection', 'dashboard.monthly_expenses'];

    private function dashboard(array $permissions = self::PARTS)
    {
        return $this->actingAs($this->userWithPermissions($permissions))->getJson($this->tenantUrl('spa-api/v1/dashboard'));
    }

    public function test_months_follow_the_academic_session(): void
    {
        $months = $this->dashboard()->assertOk()->json('data.months');

        $this->assertCount(12, $months);
        $this->assertSame('2025-04', $months[0]);
        $this->assertSame('2026-03', $months[11]);
    }

    public function test_counts_and_todays_attendance(): void
    {
        $this->dashboard()
            ->assertJsonPath('data.counts.students', 4)
            ->assertJsonPath('data.counts.guardians', 2)
            ->assertJsonPath('data.attendance_today.students', ['total' => 4, 'marked' => 4, 'present' => 3, 'absent' => 1])
            ->assertJsonPath('data.attendance_today.teachers.marked', 0);
    }

    public function test_attendance_trend_is_the_share_present(): void
    {
        $trend = $this->dashboard()->json('data.attendance_trend.students');

        $this->assertSame(75, (int) $trend[6]); // October: 3 of 4 present
        $this->assertNull($trend[0]);           // April: nothing marked
    }

    public function test_fees_count_money_in_the_month_it_came_in(): void
    {
        DB::table('invoice_master')->where('id', 2)->update(['paid_amount' => 1000, 'date_of_payment' => '2025-10-20']);

        $fees = $this->dashboard()->json('data.fees');

        $this->assertSame('3000.00', $fees['collected'][0]);  // April
        $this->assertSame('1000.00', $fees['collected'][6]);  // October, though the invoice is for May
        $this->assertSame('3000.00', $fees['billed'][1]);     // May
        $this->assertSame('1000.00', $fees['collected_today']);
        $this->assertSame('4000.00', $fees['collected_in_session']);
        $this->assertSame('2000.00', $fees['outstanding']);   // latest invoice: 3000 - 1000
    }

    public function test_every_expense_type_is_shown(): void
    {
        // The expense form offers "Bills"; the legacy chart only knew "Utilities" and showed nothing.
        $this->dashboard()
            ->assertJsonPath('data.expenses.by_type.0.type', 'Bills')
            ->assertJsonPath('data.expenses.by_type.0.amounts.6', '12000.00')
            ->assertJsonPath('data.expenses.total', '12000.00');
    }

    public function test_only_running_notices_soonest_first(): void
    {
        DB::table('notice_boards')->insert([
            ['title' => 'Old trip', 'notice' => 'Done', 'till_date' => '2025-10-01', 'user_id' => 1],
            ['title' => 'Sports day', 'notice' => 'Friday', 'till_date' => '2025-10-24', 'user_id' => 1],
        ]);

        $titles = collect($this->dashboard()->json('data.notices'))->pluck('title')->all();

        $this->assertSame(['Sports day', 'Parent-teacher meeting'], $titles);
    }

    public function test_parts_the_role_does_not_include_are_null(): void
    {
        $this->dashboard(['dashboard', 'dashboard.fee_Collection'])
            ->assertOk()
            ->assertJsonPath('data.counts', null)
            ->assertJsonPath('data.attendance_today', null)
            ->assertJsonPath('data.attendance_trend', null)
            ->assertJsonPath('data.expenses', null)
            ->assertJsonPath('data.notices', null)
            ->assertJsonPath('data.fees.outstanding', '3000.00');
    }

    public function test_dashboard_permission_is_needed(): void
    {
        $this->dashboard(['students.index'])->assertForbidden();
    }
}
