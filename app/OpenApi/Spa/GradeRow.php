<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'GradeRow', required: ['id', 'from_percent', 'to_percent', 'grade', 'name'])]
class GradeRow
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public float $from_percent;

    #[OA\Property]
    public float $to_percent;

    #[OA\Schema(example: 'A+')]
    public string $grade;

    #[OA\Schema(example: 'Excellent')]
    public string $name;
}
