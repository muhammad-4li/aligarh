<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'SmsHistoryListResponse', required: ['data', 'meta'])]
class SmsHistoryListResponse
{
    #[OA\Schema\Items(ref: SmsHistoryEntry::class)]
    public array $data;

    #[OA\Property]
    public PaginationMeta $meta;
}
