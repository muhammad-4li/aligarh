<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'InterviewAnswer', required: ['q', 'a'])]
class InterviewAnswer
{
    #[OA\Schema(description: 'The question')]
    public string $q;

    #[OA\Schema(description: 'The answer, empty when not asked')]
    public string $a;
}
