<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'FeeInvoiceListResponse', required: ['data', 'meta'])]
class FeeInvoiceListResponse
{
    #[OA\Schema\Items(ref: FeeInvoiceSummary::class)]
    public array $data;

    #[OA\Property]
    public PaginationMeta $meta;
}
