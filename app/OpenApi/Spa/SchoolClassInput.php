<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'SchoolClassInput', required: ['name', 'numeric_name', 'gr_prefix'])]
class SchoolClassInput
{
    #[OA\Schema(maxLength: 128)]
    public string $name;

    #[OA\Property]
    public int $numeric_name;

    #[OA\Schema(maxLength: 12, pattern: '^[A-Za-z0-9]+$')]
    public string $gr_prefix;

    #[OA\Property]
    public ?int $teacher_id;
}
