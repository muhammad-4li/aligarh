<?php

namespace App\Services\Dashboard;

use App\Model\AcademicSession;
use App\Model\Book;
use App\Model\Classe;
use App\Model\Employee;
use App\Model\EmployeeAttendance;
use App\Model\Expense;
use App\Model\Guardian;
use App\Model\InvoiceMaster;
use App\Model\Item;
use App\Model\NoticeBoard;
use App\Model\Student;
use App\Model\StudentAttendance;
use App\Model\Teacher;
use App\Model\TeacherAttendance;
use App\Model\User;
use App\Model\Vendor;
use App\Model\Voucher;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Figures for the dashboard, for one academic session. Each part is built only when the user may
 * see it (see DashboardController). Months run through the session (Apr → Mar), keyed "YYYY-MM".
 *
 * Differences from the legacy dashboard, on purpose (tracker B19–B22):
 *  - attendance trends are the share of marked days that were "present", not a count of all rows;
 *  - fees collected are counted in the month the money came in (date_of_payment), billed amounts in
 *    the invoice month, and "outstanding" is what each student's latest invoice still owes;
 *  - expenses are grouped by every type used (the form's "Bills" was never shown before);
 *  - notices are the ones still running, soonest first.
 */
final class DashboardData
{
    private CarbonImmutable $start;
    private CarbonImmutable $end;
    private CarbonImmutable $today;
    /** @var list<string> */
    private array $months;

    public function __construct(private AcademicSession $session, private int $sessionId)
    {
        $this->today = CarbonImmutable::today();
        $this->start = CarbonImmutable::parse($session->getRawOriginal('start'))->startOfDay();
        $this->end = CarbonImmutable::parse($session->getRawOriginal('end'))->endOfDay();
        $this->months = collect(CarbonPeriod::create($this->start->startOfMonth(), '1 month', $this->end->startOfMonth()))
            ->map(fn ($month) => $month->format('Y-m'))
            ->values()
            ->all();
    }

    /** @return list<string> */
    public function months(): array
    {
        return $this->months;
    }

    public function counts(): array
    {
        return [
            'students' => $this->students()->count(),
            'student_capacity' => (int) (tenancy()->tenant?->system_info['general']['student_capacity'] ?? 0) ?: null,
            'teachers' => Teacher::count(),
            'employees' => Employee::count(),
            'guardians' => Guardian::count(),
            'classes' => Classe::count(),
            'users' => User::count(),
            'books' => Book::count(),
            'items' => Item::count(),
            'vendors' => Vendor::count(),
            'vouchers' => Voucher::count(),
        ];
    }

    /** Today's attendance: how many are marked and present; `marked` 0 means not taken yet. */
    public function attendanceToday(): array
    {
        return [
            'students' => $this->dayAttendance(StudentAttendance::class, $this->students()->count()),
            'teachers' => $this->dayAttendance(TeacherAttendance::class, Teacher::count()),
            'employees' => $this->dayAttendance(EmployeeAttendance::class, Employee::count()),
        ];
    }

    /** Per month, the percentage of marked attendance that was "present" (null when nothing was marked). */
    public function attendanceTrend(): array
    {
        return [
            'students' => $this->monthlyRate(StudentAttendance::class),
            'teachers' => $this->monthlyRate(TeacherAttendance::class),
            'employees' => $this->monthlyRate(EmployeeAttendance::class),
        ];
    }

    public function fees(): array
    {
        $collected = InvoiceMaster::query()
            ->whereBetween('date_of_payment', [$this->start->toDateString(), $this->end->toDateString()])
            ->where('paid_amount', '>', 0)
            ->selectRaw("DATE_FORMAT(date_of_payment, '%Y-%m') as month, SUM(paid_amount) as amount")
            ->groupBy('month')
            ->pluck('amount', 'month');

        $billed = InvoiceMaster::query()
            ->whereBetween('payment_month', [$this->start->toDateString(), $this->end->toDateString()])
            ->selectRaw("DATE_FORMAT(payment_month, '%Y-%m') as month, SUM(total_amount - discount) as amount")
            ->groupBy('month')
            ->pluck('amount', 'month');

        $collectedToday = InvoiceMaster::query()->whereDate('date_of_payment', $this->today)->sum('paid_amount');

        // net_amount carries unpaid arrears forward, so each student's latest invoice holds all they owe.
        $latest = InvoiceMaster::query()
            ->selectRaw('MAX(invoice_master.id)')
            ->join('students', 'students.id', '=', 'invoice_master.student_id')
            ->where('students.session_id', $this->sessionId)
            ->where('students.active', 1)
            ->groupBy('invoice_master.student_id');
        $outstanding = InvoiceMaster::query()
            ->whereIn('id', $latest)
            ->sum(DB::raw('GREATEST(net_amount - paid_amount, 0)'));

        return [
            'collected' => $this->perMonth($collected, money: true),
            'billed' => $this->perMonth($billed, money: true),
            'collected_today' => Money::toApi($collectedToday),
            'collected_in_session' => Money::toApi($collected->sum()),
            'outstanding' => Money::toApi($outstanding),
        ];
    }

    public function expenses(): array
    {
        $rows = Expense::query()
            ->whereBetween('date', [$this->start->toDateString(), $this->end->toDateString()])
            ->selectRaw("TRIM(type) as type, DATE_FORMAT(date, '%Y-%m') as month, SUM(amount) as amount")
            ->groupBy('type', 'month')
            ->get();

        $byType = $rows
            ->groupBy(fn ($row) => ucfirst(strtolower($row->type ?: 'Others')))
            ->map(fn ($group, $type) => [
                'type' => $type,
                'amounts' => $this->perMonth($group->groupBy('month')->map->sum('amount'), money: true),
                'total' => Money::toApi($group->sum('amount')),
            ])
            ->sortByDesc(fn ($type) => (float) $type['total'])
            ->values()
            ->all();

        return [
            'by_type' => $byType,
            'total' => Money::toApi($rows->sum('amount')),
        ];
    }

    public function notices(int $limit = 5): array
    {
        return NoticeBoard::query()
            ->whereDate('till_date', '>=', $this->today)
            ->orderBy('till_date')
            ->limit($limit)
            ->get(['id', 'title', 'notice', 'till_date'])
            ->map(fn ($notice) => [
                'id' => $notice->id,
                'title' => $notice->title,
                'notice' => $notice->notice,
                'till_date' => CarbonImmutable::parse($notice->getRawOriginal('till_date'))->toDateString(),
            ])
            ->all();
    }

    private function students()
    {
        return Student::query()->where('session_id', $this->sessionId)->where('active', 1);
    }

    /** @param class-string<Model> $model */
    private function dayAttendance(string $model, int $total): array
    {
        $row = $model::query()
            ->whereDate('date', $this->today)
            ->selectRaw('COUNT(*) as marked, COALESCE(SUM(status = 1), 0) as present')
            ->first();

        return [
            'total' => $total,
            'marked' => (int) $row->marked,
            'present' => (int) $row->present,
            'absent' => (int) $row->marked - (int) $row->present,
        ];
    }

    /** @param class-string<Model> $model */
    private function monthlyRate(string $model): array
    {
        $rates = $model::query()
            ->whereBetween('date', [$this->start->toDateString(), $this->end->toDateString()])
            ->selectRaw("DATE_FORMAT(date, '%Y-%m') as month, ROUND(100 * SUM(status = 1) / COUNT(*), 1) as rate")
            ->groupBy('month')
            ->pluck('rate', 'month');

        return array_map(fn ($month) => isset($rates[$month]) ? (float) $rates[$month] : null, $this->months);
    }

    private function perMonth($values, bool $money = false): array
    {
        return array_map(
            fn ($month) => $money ? Money::toApi($values[$month] ?? 0) : (int) ($values[$month] ?? 0),
            $this->months
        );
    }
}
