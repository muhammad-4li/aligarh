<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'GuardianInput', required: ['name'])]
class GuardianInput
{
    #[OA\Schema(maxLength: 255)]
    public string $name;

    #[OA\Schema(maxLength: 32)]
    public ?string $phone;

    #[OA\Schema(format: 'email')]
    public ?string $email;

    #[OA\Schema(example: 'Teacher')]
    public ?string $profession;

    #[OA\Property]
    public ?string $address;

    #[OA\Schema(description: 'Monthly, whole rupees', minimum: 0)]
    public ?int $income;
}
