<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'BulkInvoiceResult', required: ['made', 'skipped'])]
class BulkInvoiceResult
{
    #[OA\Schema\Items(ref: MadeInvoice::class)]
    public array $made;

    #[OA\Schema\Items(ref: SkippedStudent::class)]
    public array $skipped;
}
