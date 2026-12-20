<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'QuizResults', required: ['quiz', 'students'])]
class QuizResults
{
    #[OA\Property]
    public Quiz $quiz;

    #[OA\Schema\Items(ref: QuizStudent::class)]
    public array $students;
}
