<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `tuition` and `discount` are totals for all the months; leave them out to use the monthly amounts. */
#[OA\Schema(component: 'NewInvoiceInput', required: ['months', 'issue_date', 'due_date'])]
class NewInvoiceInput
{
    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'string', example: '2025-10'))]
    public array $months;

    #[OA\Schema(format: 'date')]
    public string $issue_date;

    #[OA\Schema(format: 'date')]
    public string $due_date;

    #[OA\Property]
    public ?int $tuition;

    #[OA\Property]
    public ?int $discount;
}
