<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ImportOption', required: ['value', 'label'])]
class ImportOption
{
    #[OA\Property]
    public string $value;

    #[OA\Property]
    public string $label;
}
