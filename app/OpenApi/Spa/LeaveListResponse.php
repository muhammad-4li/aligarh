<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'LeaveListResponse', required: ['data', 'meta'])]
class LeaveListResponse
{
    #[OA\Schema\Items(ref: Leave::class)]
    public array $data;

    #[OA\Property]
    public PaginationMeta $meta;
}
