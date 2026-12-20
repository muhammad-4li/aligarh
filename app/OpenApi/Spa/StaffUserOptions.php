<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `teachers` and `employees` are those without a sign-in yet. */
#[OA\Schema(component: 'StaffUserOptions', required: ['roles', 'sessions', 'teachers', 'employees'])]
class StaffUserOptions
{
    #[OA\Schema\Items(ref: IdName::class)]
    public array $roles;

    #[OA\Schema\Items(ref: IdTitle::class)]
    public array $sessions;

    #[OA\Schema\Items(ref: PersonWithEmail::class)]
    public array $teachers;

    #[OA\Schema\Items(ref: PersonWithEmail::class)]
    public array $employees;
}
