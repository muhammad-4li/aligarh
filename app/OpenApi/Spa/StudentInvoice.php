<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `total` is after discount, without arrears; `net` adds arrears carried from earlier invoices. */
#[OA\Schema(component: 'StudentInvoice', required: ['id', 'issued_on', 'total', 'net', 'paid', 'balance', 'status'])]
class StudentInvoice
{
    #[OA\Property]
    public int $id;

    #[OA\Schema(example: '2025-05')]
    public ?string $month;

    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'string'), example: ['2025-05', '2025-06'])]
    public array $months;

    #[OA\Schema(format: 'date')]
    public ?string $issued_on;

    #[OA\Schema(format: 'date')]
    public ?string $due_date;

    #[OA\Schema(ref: Money::class)]
    public string $total;

    #[OA\Schema(ref: Money::class)]
    public string $discount;

    #[OA\Schema(ref: Money::class)]
    public string $net;

    #[OA\Schema(ref: Money::class)]
    public string $paid;

    #[OA\Schema(ref: Money::class)]
    public string $balance;

    #[OA\Schema(enum: ['paid', 'partly_paid', 'unpaid'])]
    public string $status;

    #[OA\Schema(format: 'date')]
    public ?string $paid_on;

    #[OA\Schema(ref: IdName::class, description: 'Only on a guardian\'s invoices')]
    public ?IdName $student;
}
