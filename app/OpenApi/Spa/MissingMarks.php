<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'MissingMarks', required: ['exam', 'subject', 'class'])]
class MissingMarks
{
    #[OA\Property]
    public string $exam;

    #[OA\Property]
    public string $subject;

    #[OA\Property]
    public string $class;
}
