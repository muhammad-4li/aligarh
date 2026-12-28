<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'QuizzesRecord', required: ['held', 'done', 'expected', 'missing'])]
class QuizzesRecord
{
    #[OA\Property]
    public int $held;

    #[OA\Schema(description: 'Subjects with a quiz')]
    public int $done;

    #[OA\Property]
    public int $expected;

    #[OA\Schema\Items(type: 'string')]
    public array $missing;
}
