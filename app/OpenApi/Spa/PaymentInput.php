<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `amount` in whole rupees, at most what is payable on `paid_on`. */
#[OA\Schema(component: 'PaymentInput', required: ['paid_on', 'amount', 'method'])]
class PaymentInput
{
    #[OA\Schema(format: 'date')]
    public string $paid_on;

    #[OA\Property]
    public int $amount;

    #[OA\Schema(enum: ['Cash', 'Chalan'])]
    public string $method;
}
