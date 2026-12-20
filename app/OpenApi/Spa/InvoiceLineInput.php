<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'InvoiceLineInput', required: ['name', 'amount'])]
class InvoiceLineInput
{
    #[OA\Schema(example: 'Tuition Fee')]
    public string $name;

    #[OA\Property]
    public int $amount;
}
