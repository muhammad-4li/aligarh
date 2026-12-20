<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'VoucherInput', required: ['vendor_id', 'voucher_no', 'date', 'lines'])]
class VoucherInput
{
    #[OA\Property]
    public int $vendor_id;

    #[OA\Property]
    public string $voucher_no;

    #[OA\Schema(type: 'string', format: 'date')]
    public string $date;

    #[OA\Schema\Items(ref: VoucherLineInput::class)]
    public array $lines;
}
