<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'SystemInvoiceRow', required: ['id', 'month', 'amount', 'status', 'paid_on'])]
class SystemInvoiceRow
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $month;

    #[OA\Schema(type: 'string', example: '5000.00')]
    public string $amount;

    #[OA\Property]
    public string $status;

    #[OA\Property]
    public ?string $paid_on;
}
