<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'BulkInvoiceResponse', required: ['data'])]
class BulkInvoiceResponse
{
    #[OA\Property]
    public BulkInvoiceResult $data;
}
