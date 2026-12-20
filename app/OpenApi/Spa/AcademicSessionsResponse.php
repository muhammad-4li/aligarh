<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'AcademicSessionsResponse', required: ['data'])]
class AcademicSessionsResponse
{
    #[OA\Schema\Items(ref: AcademicSession::class)]
    public array $data;
}
