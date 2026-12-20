<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'AttendanceSheet', required: ['date', 'people'])]
class AttendanceSheet
{
    #[OA\Schema(format: 'date')]
    public string $date;

    #[OA\Schema\Items(ref: AttendancePerson::class)]
    public array $people;
}
