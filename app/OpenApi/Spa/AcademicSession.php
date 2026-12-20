<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'AcademicSession', required: ['id', 'title', 'start', 'end'])]
class AcademicSession
{
    #[OA\Property]
    public int $id;

    #[OA\Schema(example: '2025-2026')]
    public string $title;

    #[OA\Schema(format: 'date', example: '2025-04-01')]
    public ?string $start;

    #[OA\Schema(format: 'date', example: '2026-03-31')]
    public ?string $end;
}
