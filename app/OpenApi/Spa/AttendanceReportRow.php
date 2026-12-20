<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `marks` maps the day of the month to present, absent or leave; unmarked days are left out. */
#[OA\Schema(component: 'AttendanceReportRow', required: ['id', 'name', 'detail', 'marks', 'present', 'absent', 'leave'])]
class AttendanceReportRow
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public ?string $detail;

    #[OA\Schema(type: 'object', additionalProperties: new OA\Schema(type: 'string', enum: ['present', 'absent', 'leave']), example: ['1' => 'present', '2' => 'absent'])]
    public object $marks;

    #[OA\Property]
    public int $present;

    #[OA\Property]
    public int $absent;

    #[OA\Property]
    public int $leave;
}
