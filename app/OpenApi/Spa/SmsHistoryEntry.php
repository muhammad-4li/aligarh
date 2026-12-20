<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'SmsHistoryEntry', required: ['id', 'message', 'recipients', 'cost', 'sent_at', 'sent_by'])]
class SmsHistoryEntry
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $message;

    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'string'))]
    public array $recipients;

    #[OA\Property]
    public int $cost;

    #[OA\Schema(type: 'string', format: 'date-time', nullable: true)]
    public ?string $sent_at;

    #[OA\Property]
    public ?string $sent_by;
}
