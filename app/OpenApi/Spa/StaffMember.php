<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/**
 * A teacher or an employee. Lists carry the short form; one person's page adds the rest.
 * Teachers have subject, father_name, husband_name and teaches; employees have role.
 */
#[OA\Schema(component: 'StaffMember', required: ['id', 'name', 'gender', 'phone', 'email', 'date_of_joining', 'photo_url', 'has_login'])]
class StaffMember
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public ?string $gender;

    #[OA\Property]
    public ?string $phone;

    #[OA\Property]
    public ?string $email;

    #[OA\Schema(format: 'date')]
    public ?string $date_of_joining;

    #[OA\Property]
    public ?string $photo_url;

    #[OA\Schema(description: 'Whether the person has a login to the app')]
    public bool $has_login;

    #[OA\Schema(description: 'Teachers only')]
    public ?string $subject;

    #[OA\Schema(description: 'Teachers only')]
    public ?string $father_name;

    #[OA\Schema(description: 'Teachers only')]
    public ?string $husband_name;

    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'string'), description: 'Teachers only: the sections they are class teacher of, e.g. "Class 5 A"')]
    public array $class_teacher_of;

    #[OA\Schema(description: 'Teachers only: subjects they are the subject teacher of')]
    public int $subjects_count;

    #[OA\Schema(description: 'Teachers only: their periods a week on the timetable')]
    public int $periods_count;

    #[OA\Schema(description: 'Employees only', example: 'Accountant')]
    public ?string $role;

    #[OA\Property]
    public ?string $religion;

    #[OA\Property]
    public ?string $qualification;

    #[OA\Property]
    public ?string $address;

    #[OA\Schema(ref: Money::class, description: 'Monthly')]
    public string $salary;

    #[OA\Schema(format: 'date')]
    public ?string $date_of_birth;

    #[OA\Property]
    public ?string $id_card;

    #[OA\Property]
    public ?bool $login_active;

    #[OA\Schema(type: 'object', description: 'Teachers only: classes, sections and subjects they look after', properties: [
        new OA\Property(property: 'classes', schema: new OA\Schema(type: 'array', items: new OA\Schema(ref: IdName::class))),
        new OA\Property(property: 'sections', schema: new OA\Schema(type: 'array', items: new OA\Schema(ref: IdName::class))),
        new OA\Property(property: 'subjects', schema: new OA\Schema(type: 'array', items: new OA\Schema(ref: IdName::class))),
    ])]
    public array $teaches;
}
