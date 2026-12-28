<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'MarksRecord', required: ['done', 'expected', 'missing'])]
class MarksRecord
{
    #[OA\Property]
    public int $done;

    #[OA\Property]
    public int $expected;

    #[OA\Schema\Items(ref: MissingMarks::class)]
    public array $missing;
}
