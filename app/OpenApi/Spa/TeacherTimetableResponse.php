<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'TeacherTimetableResponse', required: ['data'])]
class TeacherTimetableResponse
{
    #[OA\Property]
    public TeacherTimetable $data;
}
