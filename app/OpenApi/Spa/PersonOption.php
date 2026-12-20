<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'PersonOption', required: ['id', 'name', 'detail'])]
class PersonOption
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Schema(description: 'GR number and class, or job')]
    public ?string $detail;
}
