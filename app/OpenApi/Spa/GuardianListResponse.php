<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'GuardianListResponse', required: ['data', 'meta'])]
class GuardianListResponse
{
    #[OA\Schema\Items(ref: GuardianListItem::class)]
    public array $data;

    #[OA\Property]
    public PaginationMeta $meta;
}
