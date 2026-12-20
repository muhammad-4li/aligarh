<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ExpenseTypeTotal', required: ['type', 'amount', 'count'])]
class ExpenseTypeTotal
{
    #[OA\Property]
    public string $type;

    #[OA\Schema(type: 'string', example: '2500.00')]
    public string $amount;

    #[OA\Property]
    public int $count;
}
