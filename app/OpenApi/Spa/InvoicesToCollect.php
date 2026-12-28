<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `refused` lists the asked numbers that cannot be collected. */
#[OA\Schema(component: 'InvoicesToCollect', required: ['invoices', 'refused'])]
class InvoicesToCollect
{
    #[OA\Schema\Items(ref: InvoiceToCollect::class)]
    public array $invoices;

    #[OA\Schema\Items(ref: RefusedInvoice::class)]
    public array $refused;
}
