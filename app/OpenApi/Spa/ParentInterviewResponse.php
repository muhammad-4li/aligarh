<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ParentInterviewResponse', required: ['data'])]
class ParentInterviewResponse
{
    #[OA\Property]
    public ParentInterview $data;
}
