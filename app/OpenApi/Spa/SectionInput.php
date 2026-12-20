<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'SectionInput', required: ['class_id', 'name', 'nick_name', 'capacity'])]
class SectionInput
{
    #[OA\Property]
    public int $class_id;

    #[OA\Property]
    public string $name;

    #[OA\Schema(pattern: '^[A-Za-z0-9]+$')]
    public string $nick_name;

    #[OA\Schema(minimum: 0)]
    public int $capacity;

    #[OA\Property]
    public ?int $teacher_id;
}
