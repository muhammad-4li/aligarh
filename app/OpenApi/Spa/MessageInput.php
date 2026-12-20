<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** Students: a class_id for the whole class or a person_id for one student (the message goes to the guardian). Others: a person_id for one person, none for all. */
#[OA\Schema(component: 'MessageInput', required: ['audience', 'message'])]
class MessageInput
{
    #[OA\Schema(type: 'string', enum: ['students', 'guardians', 'teachers', 'employees'])]
    public string $audience;

    #[OA\Property]
    public ?int $class_id;

    #[OA\Property]
    public ?int $person_id;

    #[OA\Property]
    public string $message;
}
