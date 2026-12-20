<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'QuizResultsInput', required: ['results'])]
class QuizResultsInput
{
    #[OA\Schema\Items(ref: QuizMarkInput::class)]
    public array $results;
}
