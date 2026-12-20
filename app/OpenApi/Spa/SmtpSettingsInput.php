<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** An empty password keeps the one saved. */
#[OA\Schema(component: 'SmtpSettingsInput', required: [])]
class SmtpSettingsInput
{
    #[OA\Property]
    public ?string $mailer;

    #[OA\Property]
    public ?string $host;

    #[OA\Property]
    public ?int $port;

    #[OA\Property]
    public ?string $from_address;

    #[OA\Property]
    public ?string $username;

    #[OA\Property]
    public ?string $password;

    #[OA\Property]
    public ?string $encryption;
}
