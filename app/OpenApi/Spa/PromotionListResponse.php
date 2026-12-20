<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'PromotionListResponse', required: ['data'])]
class PromotionListResponse
{
    #[OA\Schema\Items(ref: PromotionStudent::class)]
    public array $data;
}
