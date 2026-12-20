<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'TeacherTimetable', required: ['teacher', 'periods'])]
class TeacherTimetable
{
    #[OA\Property]
    public IdName $teacher;

    #[OA\Schema\Items(ref: Period::class)]
    public array $periods;
}
