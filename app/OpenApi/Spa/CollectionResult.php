<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'CollectionResult', required: ['count', 'total'])]
class CollectionResult
{
    #[OA\Property]
    public int $count;

    #[OA\Property]
    public string $total;
}
