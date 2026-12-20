<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `low` is true when the quantity is at or below the reorder level. */
#[OA\Schema(component: 'StockItem', required: ['id', 'name', 'category', 'qty', 'location', 'reorder_level', 'low'])]
class StockItem
{
    #[OA\Property]
    public int $id;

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

    #[OA\Property]
    public bool $low;
}
