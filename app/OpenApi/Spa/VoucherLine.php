<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'VoucherLine', required: ['item', 'qty', 'rate', 'amount'])]
class VoucherLine
{
    #[OA\Property]
    public IdName $item;

    #[OA\Property]
    public int $qty;

    #[OA\Schema(type: 'string', example: '2500.00')]
    public string $rate;

    #[OA\Schema(type: 'string', example: '2500.00')]
    public string $amount;
}
