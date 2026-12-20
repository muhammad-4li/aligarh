<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ItemResponse', required: ['data'])]
class ItemResponse
{
    #[OA\Property]
    public StockItem $data;
}
