<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'MessageChannels', required: ['sms', 'mail', 'whatsapp'])]
class MessageChannels
{
    #[OA\Property]
    public bool $sms;

    #[OA\Property]
    public bool $mail;

    #[OA\Property]
    public bool $whatsapp;
}
