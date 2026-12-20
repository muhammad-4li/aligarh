<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ExamInput', required: ['kind_id', 'name', 'start_date', 'end_date', 'active'])]
class ExamInput
{
    #[OA\Property]
    public int $kind_id;

    #[OA\Schema(maxLength: 255)]
    public string $name;

    #[OA\Schema(maxLength: 1024)]
    public ?string $description;

    #[OA\Schema(format: 'date')]
    public string $start_date;

    #[OA\Schema(format: 'date')]
    public string $end_date;

    #[OA\Property]
    public bool $active;
}
