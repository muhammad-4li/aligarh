<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'InvoiceLine', required: ['name', 'amount'])]
class InvoiceLine
{
    #[OA\Property]
    public string $name;

    #[OA\Schema(type: 'string', example: '3000.00')]
    public string $amount;
}
