<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'SubjectWeights', required: ['exams', 'quizzes'])]
class SubjectWeights
{
    #[OA\Property]
    public int $exams;

    #[OA\Property]
    public int $quizzes;
}
