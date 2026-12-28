<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `jobs` lists every subject (teachers) or role (employees) in use, for the filter. */
#[OA\Schema(component: 'StaffListResponse', required: ['data', 'meta', 'jobs'])]
class StaffListResponse
{
    #[OA\Schema\Items(ref: StaffMember::class)]
    public array $data;

    #[OA\Property]
    public PaginationMeta $meta;

    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'string'))]
    public array $jobs;
}
