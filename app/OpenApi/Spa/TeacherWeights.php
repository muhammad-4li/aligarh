<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'TeacherWeights', required: ['appraisal', 'attendance', 'results', 'records'])]
class TeacherWeights
{
    #[OA\Property]
    public int $appraisal;

    #[OA\Property]
    public int $attendance;

    #[OA\Property]
    public int $results;

    #[OA\Property]
    public int $records;
}
