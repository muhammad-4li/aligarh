<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** Amount in whole rupees. */
#[OA\Schema(component: 'ExpenseInput', required: ['type', 'description', 'amount', 'date'])]
class ExpenseInput
{
    #[OA\Schema(type: 'string', enum: ['Salary', 'Bills', 'Maintenance', 'Others'])]
    public string $type;

    #[OA\Property]
    public string $description;

    #[OA\Property]
    public int $amount;

    #[OA\Schema(type: 'string', format: 'date')]
    public string $date;
}
