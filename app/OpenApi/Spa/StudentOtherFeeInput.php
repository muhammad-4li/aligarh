<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** Leave `id` out for a new fee. */
#[OA\Schema(component: 'StudentOtherFeeInput', required: ['name', 'amount', 'one_time', 'active'])]
class StudentOtherFeeInput
{
    #[OA\Property]
    public ?int $id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public int $amount;

    #[OA\Property]
    public bool $one_time;

    #[OA\Property]
    public bool $active;
}
