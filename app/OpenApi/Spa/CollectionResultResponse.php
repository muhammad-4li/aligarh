<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'CollectionResultResponse', required: ['data'])]
class CollectionResultResponse
{
    #[OA\Property]
    public CollectionResult $data;
}
