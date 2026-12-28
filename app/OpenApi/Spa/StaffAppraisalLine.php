<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StaffAppraisalLine', required: ['id', 'date', 'average', 'by'])]
class StaffAppraisalLine
{
    #[OA\Property]
    public int $id;

    #[OA\Schema(format: 'date')]
    public string $date;

    #[OA\Property]
    public float $average;

    #[OA\Property]
    public ?string $by;
}
