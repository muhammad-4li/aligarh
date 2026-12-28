<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'CollectionInput', required: ['payments'])]
class CollectionInput
{
    #[OA\Schema\Items(ref: CollectionPayment::class)]
    public array $payments;
}
