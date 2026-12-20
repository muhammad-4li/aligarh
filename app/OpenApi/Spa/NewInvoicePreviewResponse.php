<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'NewInvoicePreviewResponse', required: ['data'])]
class NewInvoicePreviewResponse
{
    #[OA\Property]
    public NewInvoicePreview $data;
}
