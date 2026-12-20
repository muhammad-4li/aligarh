<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** Give `class_id` or `guardian_id`. */
#[OA\Schema(component: 'BulkInvoiceInput', required: ['months', 'issue_date', 'due_date'])]
class BulkInvoiceInput
{
    #[OA\Property]
    public ?int $class_id;

    #[OA\Property]
    public ?int $guardian_id;

    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'string', example: '2025-10'))]
    public array $months;

    #[OA\Schema(format: 'date')]
    public string $issue_date;

    #[OA\Schema(format: 'date')]
    public string $due_date;
}
