<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `total_amount` is the sum of every expense that matches, not only this page. */
#[OA\Schema(component: 'ExpenseListResponse', required: ['data', 'meta', 'total_amount'])]
class ExpenseListResponse
{
    #[OA\Schema\Items(ref: Expense::class)]
    public array $data;

    #[OA\Property]
    public PaginationMeta $meta;

    #[OA\Schema(type: 'string', example: '2500.00')]
    public string $total_amount;
}
