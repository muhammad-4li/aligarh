<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ItemInput', required: ['name', 'category'])]
class ItemInput
{
    #[OA\Property]
    public string $name;

    #[OA\Property]
    public string $category;

    #[OA\Property]
    public ?int $qty;

    #[OA\Property]
    public ?string $location;

    #[OA\Property]
    public ?int $reorder_level;
}
