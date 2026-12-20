<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'SmtpSettings', required: ['mailer', 'host', 'port', 'from_address', 'username', 'encryption', 'has_password'])]
class SmtpSettings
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
    public ?string $encryption;

    #[OA\Property]
    public bool $has_password;
}
