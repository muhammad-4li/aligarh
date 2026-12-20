<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'VoucherListResponse', required: ['data', 'meta'])]
class VoucherListResponse
{
    #[OA\Schema\Items(ref: VoucherSummary::class)]
    public array $data;

    #[OA\Property]
    public PaginationMeta $meta;
}
