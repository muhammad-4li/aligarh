<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** Amounts in whole rupees. */
#[OA\Schema(component: 'StudentFeeInput', required: ['tuition_fee', 'late_fee', 'discount', 'additional_fees'])]
class StudentFeeInput
{
    #[OA\Property]
    public int $tuition_fee;

    #[OA\Property]
    public int $late_fee;

    #[OA\Property]
    public int $discount;

    #[OA\Schema\Items(ref: StudentOtherFeeInput::class)]
    public array $additional_fees;
}
