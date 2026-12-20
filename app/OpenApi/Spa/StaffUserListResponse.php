<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StaffUserListResponse', required: ['data', 'meta'])]
class StaffUserListResponse
{
    #[OA\Schema\Items(ref: StaffUser::class)]
    public array $data;

    #[OA\Property]
    public PaginationMeta $meta;
}
