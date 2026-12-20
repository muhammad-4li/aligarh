<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** Empty api_token or api_secret keeps the one saved. The sender is 3 to 11 characters with no spaces. */
#[OA\Schema(component: 'SmsSettingsInput', required: [])]
class SmsSettingsInput
{
    #[OA\Property]
    public ?string $provider;

    #[OA\Property]
    public ?string $url;

    #[OA\Property]
    public ?string $api_token;

    #[OA\Property]
    public ?string $api_secret;

    #[OA\Property]
    public ?string $sender;
}
