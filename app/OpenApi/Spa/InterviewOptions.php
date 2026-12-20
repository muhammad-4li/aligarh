<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'InterviewOptions', required: ['qualifications', 'family_structures', 'parents_living'])]
class InterviewOptions
{
    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'string'))]
    public array $qualifications;

    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'string'))]
    public array $family_structures;

    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'string'))]
    public array $parents_living;
}
