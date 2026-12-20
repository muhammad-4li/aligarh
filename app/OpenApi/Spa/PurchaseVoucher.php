<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `amount` = the sum of quantity × rate. */
#[OA\Schema(component: 'PurchaseVoucher', required: ['id', 'voucher_no', 'date', 'vendor', 'amount', 'lines_count', 'lines'])]
class PurchaseVoucher
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $voucher_no;

    #[OA\Schema(type: 'string', format: 'date')]
    public string $date;

    #[OA\Property]
    public ?IdName $vendor;

    #[OA\Schema(type: 'string', example: '2500.00')]
    public string $amount;

    #[OA\Property]
    public int $lines_count;

    #[OA\Schema\Items(ref: VoucherLine::class)]
    public array $lines;
}
