<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'PeriodResponse', required: ['data'])]
class PeriodResponse
{
    #[OA\Property]
    public Period $data;
}
