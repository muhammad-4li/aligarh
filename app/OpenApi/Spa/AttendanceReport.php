<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'AttendanceReport', required: ['month', 'days', 'people'])]
class AttendanceReport
{
    #[OA\Schema(example: '2025-10')]
    public string $month;

    #[OA\Schema\Items(ref: AttendanceReportDay::class)]
    public array $days;

    #[OA\Schema\Items(ref: AttendanceReportRow::class)]
    public array $people;
}
