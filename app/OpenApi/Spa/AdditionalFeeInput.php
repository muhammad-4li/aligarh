<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** A fee on top of tuition, e.g. transport. Whole rupees. */
#[OA\Schema(component: 'AdditionalFeeInput', required: ['name', 'amount'])]
class AdditionalFeeInput
{
    #[OA\Schema(maxLength: 256)]
    public string $name;

    #[OA\Schema(minimum: 0)]
    public int $amount;

    #[OA\Property]
    public bool $one_time = false;

    #[OA\Property]
    public bool $active = true;
}
