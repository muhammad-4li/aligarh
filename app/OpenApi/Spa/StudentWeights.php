<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StudentWeights', required: ['exams', 'quizzes', 'attendance', 'reviews'])]
class StudentWeights
{
    #[OA\Property]
    public int $exams;

    #[OA\Property]
    public int $quizzes;

    #[OA\Property]
    public int $attendance;

    #[OA\Property]
    public int $reviews;
}
