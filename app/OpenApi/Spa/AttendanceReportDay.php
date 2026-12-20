<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'AttendanceReportDay', required: ['day', 'date', 'weekend'])]
class AttendanceReportDay
{
    #[OA\Property]
    public int $day;

    #[OA\Schema(format: 'date')]
    public string $date;

    #[OA\Property]
    public bool $weekend;
}
