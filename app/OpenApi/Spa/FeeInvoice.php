<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `total` includes arrears; `net` = total - discount. */
#[OA\Schema(component: 'FeeInvoice', required: ['id', 'student', 'months', 'issued_on', 'due_date', 'net', 'late_fee', 'paid', 'paid_on', 'status', 'lines', 'total', 'arrears', 'discount', 'payable_after_due', 'method', 'can_remove_payment'])]
class FeeInvoice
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

    #[OA\Schema\Items(ref: InvoiceLine::class)]
    public array $lines;

    #[OA\Schema(type: 'string', example: '3000.00')]
    public string $total;

    #[OA\Schema(type: 'string', example: '3000.00')]
    public string $arrears;

    #[OA\Schema(type: 'string', example: '3000.00')]
    public string $discount;

    #[OA\Schema(type: 'string', example: '3000.00')]
    public string $payable_after_due;

    #[OA\Schema(enum: ['Cash', 'Chalan'], nullable: true)]
    public ?string $method;

    #[OA\Schema(description: 'False once a newer invoice of the student exists')]
    public bool $can_remove_payment;
}
