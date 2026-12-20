<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StudentListResponse', required: ['data', 'meta'])]
class StudentListResponse
{
    #[OA\Schema\Items(ref: StudentListItem::class)]
    public array $data;

    #[OA\Schema(ref: PaginationMeta::class)]
    public PaginationMeta $meta;
}
