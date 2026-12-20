<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** Teachers need qualification; employees need role and religion. Salary is monthly, whole rupees. */
#[OA\Schema(component: 'StaffInput', required: ['name', 'gender', 'salary'])]
class StaffInput
{
    #[OA\Property]
    public string $name;

    #[OA\Schema(enum: ['Male', 'Female'])]
    public string $gender;

    #[OA\Property]
    public ?string $email;

    #[OA\Property]
    public ?string $phone;

    #[OA\Property]
    public ?string $address;

    #[OA\Schema(minimum: 0)]
    public int $salary;

    #[OA\Schema(format: 'date')]
    public ?string $date_of_birth;

    #[OA\Schema(format: 'date')]
    public ?string $date_of_joining;

    #[OA\Schema(description: 'Unique')]
    public ?string $id_card;

    #[OA\Property]
    public ?string $religion;

    #[OA\Property]
    public ?string $qualification;

    #[OA\Schema(description: 'Teachers')]
    public ?string $subject;

    #[OA\Schema(description: 'Teachers')]
    public ?string $f_name;

    #[OA\Schema(description: 'Teachers')]
    public ?string $husband_name;

    #[OA\Schema(description: 'Employees')]
    public ?string $role;
}
