<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `options` are the allowed texts of a `choice` column. */
#[OA\Schema(component: 'ImportColumn', required: ['key', 'label', 'required', 'kind', 'hint', 'options'])]
class ImportColumn
{
    #[OA\Property]
    public string $key;

    #[OA\Property]
    public string $label;

    #[OA\Property]
    public bool $required;

    #[OA\Schema(enum: ['text', 'date', 'number', 'phone', 'email', 'id_card', 'choice'])]
    public string $kind;

    #[OA\Property]
    public ?string $hint;

    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'string'))]
    public array $options;
}
