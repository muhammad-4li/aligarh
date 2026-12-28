<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'AttendanceAnalysis', required: ['period', 'rules', 'total', 'classes', 'months', 'weekdays', 'low_count', 'low'])]
class AttendanceAnalysis
{
    #[OA\Property]
    public PerformancePeriod $period;

    #[OA\Property]
    public PerformanceRules $rules;

    #[OA\Property]
    public AttendanceTotals $total;

    #[OA\Schema\Items(ref: ClassAttendanceTotals::class)]
    public array $classes;

    #[OA\Schema\Items(ref: AttendanceMonthTotals::class)]
    public array $months;

    #[OA\Schema\Items(ref: WeekdayAttendanceTotals::class)]
    public array $weekdays;

    #[OA\Property]
    public int $low_count;

    #[OA\Schema\Items(ref: LowAttendanceStudent::class)]
    public array $low;
}
