<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `problems` is keyed "<row>|<column>"; `blocker` is a reason that is not about one cell. */
#[OA\Schema(component: 'ImportCheckResult', required: ['rows', 'problems', 'blocker', 'summary', 'notes', 'questions', 'ready'])]
class ImportCheckResult
{
    #[OA\Schema\Items(ref: ImportRow::class)]
    public array $rows;

    #[OA\Schema(type: 'object', additionalProperties: new OA\Schema(type: 'string'))]
    public object $problems;

    #[OA\Property]
    public ?string $blocker;

    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'string'))]
    public array $summary;

    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'string'))]
    public array $notes;

    #[OA\Schema\Items(ref: ImportQuestion::class)]
    public array $questions;

    #[OA\Property]
    public bool $ready;
}
