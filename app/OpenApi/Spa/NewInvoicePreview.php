<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'NewInvoicePreview', required: ['student', 'blocked', 'last_invoice', 'months', 'monthly', 'amounts'])]
class NewInvoicePreview
{
    #[OA\Property]
    public InvoiceStudent $student;

    #[OA\Property]
    public ?string $blocked;

    #[OA\Property]
    public ?LastInvoiceRef $last_invoice;

    #[OA\Schema\Items(ref: OpenMonth::class)]
    public array $months;

    #[OA\Property]
    public MonthlyFee $monthly;

    #[OA\Property]
    public NewInvoiceAmounts $amounts;
}
