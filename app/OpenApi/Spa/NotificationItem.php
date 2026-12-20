<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `link` is a page of the classic screens, when there is one. */
#[OA\Schema(component: 'NotificationItem', required: ['id', 'text', 'link', 'read', 'created_at'])]
class NotificationItem
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $text;

    #[OA\Property]
    public ?string $link;

    #[OA\Property]
    public bool $read;

    #[OA\Schema(type: 'string', format: 'date-time', nullable: true)]
    public ?string $created_at;
}
