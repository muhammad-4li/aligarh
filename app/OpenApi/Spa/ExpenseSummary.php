<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ExpenseSummary', required: ['from', 'to', 'by_type', 'total', 'count'])]
class ExpenseSummary
{
    #[OA\Schema(type: 'string', format: 'date')]
    public string $from;

    #[OA\Schema(type: 'string', format: 'date')]
    public string $to;

    #[OA\Schema\Items(ref: ExpenseTypeTotal::class)]
    public array $by_type;

    #[OA\Schema(type: 'string', example: '2500.00')]
    public string $total;

    #[OA\Property]
    public int $count;
}
