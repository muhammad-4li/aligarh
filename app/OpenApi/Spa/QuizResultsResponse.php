<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'QuizResultsResponse', required: ['data'])]
class QuizResultsResponse
{
    #[OA\Property]
    public QuizResults $data;
}
