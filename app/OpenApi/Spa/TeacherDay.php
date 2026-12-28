<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'TeacherDay', required: ['day', 'periods'])]
class TeacherDay
{
    #[OA\Schema(example: 'Monday')]
    public string $day;

    #[OA\Property]
    public int $periods;
}
