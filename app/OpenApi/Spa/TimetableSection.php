<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'TimetableSection', required: ['id', 'name', 'periods'])]
class TimetableSection
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Schema\Items(ref: Period::class)]
    public array $periods;
}
