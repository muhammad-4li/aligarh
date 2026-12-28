<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `net` is payable up to the due date; after it the late fee is added. */
#[OA\Schema(component: 'InvoiceToCollect', required: ['id', 'student', 'months', 'due_date', 'net', 'late_fee'])]
class InvoiceToCollect
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public ?InvoiceStudent $student;

    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'string', example: '2025-10'))]
    public array $months;

    #[OA\Schema(format: 'date')]
    public ?string $due_date;

    #[OA\Schema(type: 'string', example: '3000.00')]
    public string $net;

    #[OA\Schema(type: 'string', example: '3000.00')]
    public string $late_fee;
}
