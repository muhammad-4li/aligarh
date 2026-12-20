<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `net` = total - discount + arrears; the late fee is added after the due date. */
#[OA\Schema(component: 'NewInvoiceAmounts', required: ['tuition', 'others', 'total', 'discount', 'arrears', 'net', 'late_fee'])]
class NewInvoiceAmounts
{
    #[OA\Schema(type: 'string', example: '3000.00')]
    public string $tuition;

    #[OA\Schema\Items(ref: OtherFeeAmount::class)]
    public array $others;

    #[OA\Schema(type: 'string', example: '3000.00')]
    public string $total;

    #[OA\Schema(type: 'string', example: '3000.00')]
    public string $discount;

    #[OA\Schema(type: 'string', example: '3000.00')]
    public string $arrears;

    #[OA\Schema(type: 'string', example: '3000.00')]
    public string $net;

    #[OA\Schema(type: 'string', example: '3000.00')]
    public string $late_fee;
}
