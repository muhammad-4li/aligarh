<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** An empty api_token keeps the one saved. */
#[OA\Schema(component: 'WhatsAppSettingsInput', required: [])]
class WhatsAppSettingsInput
{
    #[OA\Property]
    public ?string $provider;

    #[OA\Property]
    public ?string $url;

    #[OA\Property]
    public ?string $api_token;

    #[OA\Property]
    public ?string $phone_id;

    #[OA\Property]
    public ?string $type;
}
