<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'AlertSettingInput', required: ['id', 'mail', 'sms', 'whatsapp'])]
class AlertSettingInput
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public bool $mail;

    #[OA\Property]
    public bool $sms;

    #[OA\Property]
    public bool $whatsapp;
}
