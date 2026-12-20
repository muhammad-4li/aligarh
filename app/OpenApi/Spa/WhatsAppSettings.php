<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'WhatsAppSettings', required: ['provider', 'url', 'phone_id', 'type', 'has_api_token'])]
class WhatsAppSettings
{
    #[OA\Property]
    public ?string $provider;

    #[OA\Property]
    public ?string $url;

    #[OA\Property]
    public ?string $phone_id;

    #[OA\Property]
    public ?string $type;

    #[OA\Property]
    public bool $has_api_token;
}
