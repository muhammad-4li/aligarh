<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'MessageLogListResponse', required: ['data', 'meta'])]
class MessageLogListResponse
{
    #[OA\Schema\Items(ref: MessageLogEntry::class)]
    public array $data;

    #[OA\Property]
    public PaginationMeta $meta;
}
