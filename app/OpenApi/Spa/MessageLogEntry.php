<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'MessageLogEntry', required: ['id', 'type', 'to', 'message', 'sent', 'status_code', 'detail', 'sent_at', 'sent_by'])]
class MessageLogEntry
{
    #[OA\Property]
    public int $id;

    #[OA\Schema(type: 'string', enum: ['sms', 'mail', 'whatsapp'])]
    public string $type;

    #[OA\Property]
    public ?string $to;

    #[OA\Property]
    public ?string $message;

    #[OA\Property]
    public bool $sent;

    #[OA\Property]
    public ?int $status_code;

    #[OA\Property]
    public ?string $detail;

    #[OA\Schema(type: 'string', format: 'date-time', nullable: true)]
    public ?string $sent_at;

    #[OA\Property]
    public ?string $sent_by;
}
