<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'VendorInput', required: ['name', 'contact_person'])]
class VendorInput
{
    #[OA\Property]
    public string $name;

    #[OA\Property]
    public string $contact_person;

    #[OA\Property]
    public ?string $email;

    #[OA\Property]
    public ?string $phone;

    #[OA\Property]
    public ?string $address;
}
