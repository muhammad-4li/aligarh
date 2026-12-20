<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'LastInvoiceRef', required: ['id', 'due_date'])]
class LastInvoiceRef
{
    #[OA\Property]
    public int $id;

    #[OA\Schema(format: 'date')]
    public ?string $due_date;
}
