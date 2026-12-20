<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** The section decides the class the student moves into. */
#[OA\Schema(component: 'PromotionMove', required: ['student_id', 'section_id'])]
class PromotionMove
{
    #[OA\Property]
    public int $student_id;

    #[OA\Property]
    public int $section_id;
}
