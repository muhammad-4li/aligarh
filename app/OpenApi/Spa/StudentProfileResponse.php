<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StudentProfileResponse', required: ['data'])]
class StudentProfileResponse
{
    #[OA\Schema(ref: StudentProfile::class)]
    public StudentProfile $data;
}
