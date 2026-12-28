<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'RefusedInvoice', required: ['id', 'reason'])]
class RefusedInvoice
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $reason;
}
