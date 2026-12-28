<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'GradeCount', required: ['grade', 'count'])]
class GradeCount
{
    #[OA\Property]
    public ?string $grade;

    #[OA\Property]
    public int $count;
}
