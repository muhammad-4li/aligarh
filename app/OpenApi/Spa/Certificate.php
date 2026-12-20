<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `html` is cleaned: formatting and tables stay, scripts and event attributes are removed. */
#[OA\Schema(component: 'Certificate', required: ['id', 'title', 'html', 'student', 'updated_at'])]
class Certificate
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $title;

    #[OA\Property]
    public string $html;

    #[OA\Property]
    public ?IdName $student;

    #[OA\Schema(format: 'date')]
    public ?string $updated_at;
}
