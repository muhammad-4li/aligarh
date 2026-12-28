<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'InvoicesToCollectResponse', required: ['data'])]
class InvoicesToCollectResponse
{
    #[OA\Property]
    public InvoicesToCollect $data;
}
