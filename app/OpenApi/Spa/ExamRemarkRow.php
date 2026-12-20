<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ExamRemarkRow', required: ['id', 'name', 'gr_no', 'obtained', 'percentage', 'remarks'])]
class ExamRemarkRow
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public ?string $gr_no;

    #[OA\Property]
    public float $obtained;

    #[OA\Schema(type: 'number', nullable: true)]
    public ?float $percentage;

    #[OA\Property]
    public ?string $remarks;
}
