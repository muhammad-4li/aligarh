<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'PromotionResultResponse', required: ['data'])]
class PromotionResultResponse
{
    #[OA\Property]
    public PromotionResult $data;
}
