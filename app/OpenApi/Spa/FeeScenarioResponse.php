<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'FeeScenarioResponse', required: ['data'])]
class FeeScenarioResponse
{
    #[OA\Property]
    public FeeScenario $data;

    #[OA\Schema(type: 'integer', description: 'Only after apply_to "all": how many students were changed')]
    public ?int $students_updated;
}
