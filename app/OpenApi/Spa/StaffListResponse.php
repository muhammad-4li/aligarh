<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StaffListResponse', required: ['data', 'meta'])]
class StaffListResponse
{
    #[OA\Schema\Items(ref: StaffMember::class)]
    public array $data;

    #[OA\Property]
    public PaginationMeta $meta;
}
