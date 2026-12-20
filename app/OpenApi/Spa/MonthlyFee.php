<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'MonthlyFee', required: ['tuition', 'discount'])]
class MonthlyFee
{
    #[OA\Schema(type: 'string', example: '3000.00')]
    public string $tuition;

    #[OA\Schema(type: 'string', example: '3000.00')]
    public string $discount;
}
