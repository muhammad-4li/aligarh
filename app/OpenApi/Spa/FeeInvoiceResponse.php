<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'FeeInvoiceResponse', required: ['data'])]
class FeeInvoiceResponse
{
    #[OA\Property]
    public FeeInvoice $data;
}
