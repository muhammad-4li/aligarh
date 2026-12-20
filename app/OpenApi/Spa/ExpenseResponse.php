<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ExpenseResponse', required: ['data'])]
class ExpenseResponse
{
    #[OA\Property]
    public Expense $data;
}
