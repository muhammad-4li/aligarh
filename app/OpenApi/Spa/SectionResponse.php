<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'SectionResponse', required: ['data'])]
class SectionResponse
{
    #[OA\Property]
    public SectionDetail $data;
}
