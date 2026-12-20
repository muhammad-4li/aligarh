<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** Amounts in whole rupees. `total` = tuition + the other fees that are on. `studying` = students studying now. */
#[OA\Schema(component: 'FeeScenario', required: ['tuition_fee', 'late_fee', 'additional_fees', 'total', 'studying'])]
class FeeScenario
{
    #[OA\Property]
    public int $tuition_fee;

    #[OA\Property]
    public int $late_fee;

    #[OA\Schema\Items(ref: FeeScenarioFee::class)]
    public array $additional_fees;

    #[OA\Property]
    public int $total;

    #[OA\Property]
    public int $studying;
}
