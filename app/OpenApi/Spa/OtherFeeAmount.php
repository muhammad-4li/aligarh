<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'OtherFeeAmount', required: ['name', 'amount', 'onetime'])]
class OtherFeeAmount
{
    #[OA\Property]
    public string $name;

    #[OA\Schema(type: 'string', example: '3000.00')]
    public string $amount;

    #[OA\Property]
    public bool $onetime;
}
