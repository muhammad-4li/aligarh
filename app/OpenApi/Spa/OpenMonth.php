<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `invoice_id` is set when the month is already invoiced. */
#[OA\Schema(component: 'OpenMonth', required: ['month', 'invoice_id'])]
class OpenMonth
{
    #[OA\Schema(example: '2025-10')]
    public string $month;

    #[OA\Property]
    public ?int $invoice_id;
}
