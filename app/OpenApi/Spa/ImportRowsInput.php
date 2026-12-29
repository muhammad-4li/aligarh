<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `answers` is keyed by question. */
#[OA\Schema(component: 'ImportRowsInput', required: ['rows'])]
class ImportRowsInput
{
    #[OA\Schema\Items(ref: ImportRow::class)]
    public array $rows;

    #[OA\Schema(type: 'object', additionalProperties: new OA\Schema(type: 'string'))]
    public ?object $answers;

    #[OA\Property]
    public ?string $file_name;
}
