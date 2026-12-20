<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'QuizResponse', required: ['data'])]
class QuizResponse
{
    #[OA\Property]
    public Quiz $data;
}
