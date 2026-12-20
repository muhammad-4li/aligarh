<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** Send only the connections to change. */
#[OA\Schema(component: 'IntegrationSettingsInput', required: [])]
class IntegrationSettingsInput
{
    #[OA\Property]
    public SmtpSettingsInput $smtp;

    #[OA\Property]
    public SmsSettingsInput $sms;

    #[OA\Property]
    public WhatsAppSettingsInput $whatsapp;
}
