<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `net` is payable up to the due date; after it the late fee is added. */
#[OA\Schema(component: 'FeeInvoiceSummary', required: ['id', 'student', 'months', 'issued_on', 'due_date', 'net', 'late_fee', 'paid', 'paid_on', 'status'])]
class FeeInvoiceSummary
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public ?InvoiceStudent $student;

    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'string', example: '2025-10'))]
    public array $months;

    #[OA\Schema(format: 'date')]
    public ?string $issued_on;

    #[OA\Schema(format: 'date')]
    public ?string $due_date;

    #[OA\Schema(type: 'string', example: '3000.00')]
    public string $net;

    #[OA\Schema(type: 'string', example: '3000.00')]
    public string $late_fee;

    #[OA\Schema(type: 'string', example: '3000.00')]
    public string $paid;

    #[OA\Schema(format: 'date')]
    public ?string $paid_on;

    #[OA\Schema(enum: ['unpaid', 'overdue', 'partly_paid', 'paid'])]
    public string $status;
}
