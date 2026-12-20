<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** Passwords, tokens and secrets are never sent back; `has_…` says whether one is saved. */
#[OA\Schema(component: 'IntegrationSettings', required: ['smtp', 'sms', 'whatsapp'])]
class IntegrationSettings
{
    #[OA\Property]
    public SmtpSettings $smtp;

    #[OA\Property]
    public SmsSettings $sms;

    #[OA\Property]
    public WhatsAppSettings $whatsapp;
}
