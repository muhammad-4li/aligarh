<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'GuardianOptionsResponse', required: ['data'])]
class GuardianOptionsResponse
{
    #[OA\Schema\Items(ref: GuardianOption::class)]
    public array $data;
}
