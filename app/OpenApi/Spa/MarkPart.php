<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'MarkPart', required: ['name', 'marks'])]
class MarkPart
{
    #[OA\Schema(example: 'Theory')]
    public string $name;

    #[OA\Schema(example: 75)]
    public int $marks;
}
