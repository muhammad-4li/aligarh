<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'PromotionResult', required: ['moved'])]
class PromotionResult
{
    #[OA\Property]
    public int $moved;
}
