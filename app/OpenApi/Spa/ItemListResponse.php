<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `categories` lists every category in use. `locations` lists every place in use. */
#[OA\Schema(component: 'ItemListResponse', required: ['data', 'meta', 'categories', 'locations'])]
class ItemListResponse
{
    #[OA\Schema\Items(ref: StockItem::class)]
    public array $data;

    #[OA\Property]
    public PaginationMeta $meta;

    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'string'))]
    public array $categories;

    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'string'))]
    public array $locations;
}
