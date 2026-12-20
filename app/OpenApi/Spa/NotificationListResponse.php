<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'NotificationListResponse', required: ['data', 'meta', 'unread'])]
class NotificationListResponse
{
    #[OA\Schema\Items(ref: NotificationItem::class)]
    public array $data;

    #[OA\Property]
    public PaginationMeta $meta;

    #[OA\Property]
    public int $unread;
}
