<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'EnquiryListResponse', required: ['data', 'meta'])]
class EnquiryListResponse
{
    #[OA\Schema\Items(ref: Enquiry::class)]
    public array $data;

    #[OA\Property]
    public PaginationMeta $meta;
}
