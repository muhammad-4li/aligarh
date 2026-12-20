<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'GeneralSettingsInput', required: ['name', 'title', 'address', 'bank_name', 'bank_address', 'bank_account_no', 'show_chalan_terms', 'show_bank_copy', 'show_chalan_barcode', 'percentage_decimal_places'])]
class GeneralSettingsInput
{
    #[OA\Property]
    public string $name;

    #[OA\Property]
    public string $title;

    #[OA\Property]
    public string $address;

    #[OA\Property]
    public ?string $contact_name;

    #[OA\Property]
    public ?string $contact_no;

    #[OA\Property]
    public ?string $contact_email;

    #[OA\Property]
    public string $bank_name;

    #[OA\Property]
    public string $bank_address;

    #[OA\Property]
    public string $bank_account_no;

    #[OA\Property]
    public ?string $chalan_term_and_Condition;

    #[OA\Property]
    public bool $show_chalan_terms;

    #[OA\Property]
    public bool $show_bank_copy;

    #[OA\Property]
    public bool $show_chalan_barcode;

    #[OA\Property]
    public int $percentage_decimal_places;
}
