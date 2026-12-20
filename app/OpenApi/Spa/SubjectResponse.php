<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'SubjectResponse', required: ['data'])]
class SubjectResponse
{
    #[OA\Property]
    public Subject $data;
}
