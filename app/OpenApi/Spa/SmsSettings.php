<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'SmsSettings', required: ['provider', 'url', 'sender', 'has_api_token', 'has_api_secret'])]
class SmsSettings
{
    #[OA\Property]
    public ?string $provider;

    #[OA\Property]
    public ?string $url;

    #[OA\Property]
    public ?string $sender;

    #[OA\Property]
    public bool $has_api_token;

    #[OA\Property]
    public bool $has_api_secret;
}
