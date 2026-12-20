<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'FeeScenarioInput', required: ['apply_to', 'tuition_fee', 'late_fee', 'additional_fees'])]
class FeeScenarioInput
{
    #[OA\Schema(enum: ['new', 'all'], description: '"new": defaults for new students. "all": every studying student now.')]
    public string $apply_to;

    #[OA\Property]
    public int $tuition_fee;

    #[OA\Property]
    public int $late_fee;

    #[OA\Schema\Items(ref: FeeScenarioFee::class)]
    public array $additional_fees;
}
