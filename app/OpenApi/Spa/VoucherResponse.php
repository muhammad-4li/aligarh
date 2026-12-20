<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'VoucherResponse', required: ['data'])]
class VoucherResponse
{
    #[OA\Property]
    public PurchaseVoucher $data;
}
