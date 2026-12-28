<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `schools` lists every previous school given, for the filter. */
#[OA\Schema(component: 'EnquiryListResponse', required: ['data', 'meta', 'schools'])]
class EnquiryListResponse
{
    #[OA\Schema\Items(ref: Enquiry::class)]
    public array $data;

    #[OA\Property]
    public PaginationMeta $meta;

    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'string'))]
    public array $schools;
}
