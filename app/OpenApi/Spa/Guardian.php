<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'Guardian', required: ['id', 'name', 'phone', 'email', 'address', 'profession', 'income', 'children'])]
class Guardian
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public ?string $phone;

    #[OA\Property]
    public ?string $email;

    #[OA\Property]
    public ?string $address;

    #[OA\Property]
    public ?string $profession;

    #[OA\Schema(ref: Money::class, description: 'Monthly; null when not given as a number')]
    public ?string $income;

    #[OA\Schema\Items(ref: GuardianChild::class)]
    public array $children;

    #[OA\Schema(ref: Money::class, description: 'Monthly fees of the children studying; only for users who see fees')]
    public string $monthly_fee_total;
}
