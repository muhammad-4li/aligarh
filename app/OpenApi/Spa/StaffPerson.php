<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StaffPerson', required: ['id', 'kind', 'name', 'job', 'joined', 'photo_url'])]
class StaffPerson
{
    #[OA\Property]
    public int $id;

    #[OA\Schema(enum: ['teacher', 'employee'])]
    public string $kind;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public ?string $job;

    #[OA\Schema(format: 'date')]
    public ?string $joined;

    #[OA\Property]
    public ?string $photo_url;
}
