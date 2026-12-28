<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `id` is the invoice number; `amount` in whole rupees, at most what is payable on `paid_on`. */
#[OA\Schema(component: 'CollectionPayment', required: ['id', 'amount', 'paid_on', 'method'])]
class CollectionPayment
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public int $amount;

    #[OA\Schema(format: 'date')]
    public string $paid_on;

    #[OA\Schema(enum: ['Cash', 'Chalan'])]
    public string $method;
}
