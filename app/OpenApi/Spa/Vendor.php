<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `vouchers` = how many purchase vouchers the vendor has. */
#[OA\Schema(component: 'Vendor', required: ['id', 'name', 'contact_person', 'email', 'phone', 'address', 'vouchers'])]
class Vendor
{
    #[OA\Property]
    public int $id;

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

    #[OA\Property]
    public int $vouchers;
}
