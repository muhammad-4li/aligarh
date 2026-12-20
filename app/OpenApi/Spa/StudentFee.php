<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `total` = tuition + the other fees that are on; `net` = total - discount (each month). */
#[OA\Schema(component: 'StudentFee', required: ['student', 'tuition_fee', 'late_fee', 'discount', 'total', 'net', 'additional_fees'])]
class StudentFee
{
    #[OA\Property]
    public IdName $student;

    #[OA\Schema(type: 'string', example: '3000.00')]
    public string $tuition_fee;

    #[OA\Schema(type: 'string', example: '3000.00')]
    public string $late_fee;

    #[OA\Schema(type: 'string', example: '3000.00')]
    public string $discount;

    #[OA\Schema(type: 'string', example: '3000.00')]
    public string $total;

    #[OA\Schema(type: 'string', example: '3000.00')]
    public string $net;

    #[OA\Schema\Items(ref: StudentOtherFee::class)]
    public array $additional_fees;
}
