<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'PromotionInput', required: ['from_session', 'to_session', 'from_class', 'moves'])]
class PromotionInput
{
    #[OA\Property]
    public int $from_session;

    #[OA\Property]
    public int $to_session;

    #[OA\Property]
    public int $from_class;

    #[OA\Schema\Items(ref: PromotionMove::class)]
    public array $moves;
}
