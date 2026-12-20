<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** Amounts in whole rupees. The total is the sum of `lines`; the net is the total less `discount`. */
#[OA\Schema(component: 'InvoiceEditInput', required: ['issue_date', 'due_date', 'months', 'lines', 'discount', 'late_fee'])]
class InvoiceEditInput
{
    #[OA\Schema(format: 'date')]
    public string $issue_date;

    #[OA\Schema(format: 'date')]
    public string $due_date;

    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'string', example: '2025-10'))]
    public array $months;

    #[OA\Schema\Items(ref: InvoiceLineInput::class)]
    public array $lines;

    #[OA\Property]
    public int $discount;

    #[OA\Property]
    public int $late_fee;
}
