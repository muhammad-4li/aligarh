<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'MeUser', required: ['id', 'name', 'email', 'type', 'is_developer'])]
class MeUser
{
    #[OA\Property]
    public int $id;

    #[OA\Schema(example: 'admin')]
    public string $name;

    /** The teacher's or employee's own name, when the sign-in belongs to one. */
    #[OA\Schema(example: 'Ayesha Siddiqui')]
    public ?string $full_name;

    #[OA\Schema(format: 'uri', description: 'Their photo, when they have one.')]
    public ?string $photo_url;

    #[OA\Schema(format: 'email')]
    public string $email;

    #[OA\Schema(enum: ['employee', 'teacher'])]
    public string $type;

    /** Developers see every module, whatever the school has switched on. */
    #[OA\Property]
    public bool $is_developer;
}
