<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'VendorListResponse', required: ['data', 'meta'])]
class VendorListResponse
{
    #[OA\Schema\Items(ref: Vendor::class)]
    public array $data;

    #[OA\Property]
    public PaginationMeta $meta;
}
