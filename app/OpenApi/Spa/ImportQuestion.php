<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `answer` is null until someone answers; nothing is saved before that. */
#[OA\Schema(component: 'ImportQuestion', required: ['key', 'text', 'options', 'answer'])]
class ImportQuestion
{
    #[OA\Property]
    public string $key;

    #[OA\Property]
    public string $text;

    #[OA\Schema\Items(ref: ImportOption::class)]
    public array $options;

    #[OA\Property]
    public ?string $answer;
}
