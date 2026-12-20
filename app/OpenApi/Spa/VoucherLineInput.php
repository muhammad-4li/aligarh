<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** Rate in whole rupees. */
#[OA\Schema(component: 'VoucherLineInput', required: ['item_id', 'qty', 'rate'])]
class VoucherLineInput
{
    #[OA\Property]
    public int $item_id;

    #[OA\Property]
    public int $qty;

    #[OA\Property]
    public int $rate;
}
