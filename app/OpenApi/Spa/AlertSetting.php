<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'AlertSetting', required: ['id', 'name', 'label', 'mail', 'sms', 'whatsapp'])]
class AlertSetting
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public string $label;

    #[OA\Property]
    public bool $mail;

    #[OA\Property]
    public bool $sms;

    #[OA\Property]
    public bool $whatsapp;
}
