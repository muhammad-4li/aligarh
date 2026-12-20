<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'TimetableResponse', required: ['data'])]
class TimetableResponse
{
    #[OA\Property]
    public Timetable $data;
}
