<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `saved` is false when nothing was recorded yet; the questions are then the school's list with empty answers. */
#[OA\Schema(component: 'ParentInterview', required: ['saved', 'student', 'boys', 'girls', 'questions', 'questions_montessori', 'options'])]
class ParentInterview extends ParentInterviewInput
{
    #[OA\Property]
    public bool $saved;

    #[OA\Schema(type: 'object', properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer')),
        new OA\Property(property: 'name', schema: new OA\Schema(type: 'string')),
        new OA\Property(property: 'gender', schema: new OA\Schema(type: ['string', 'null'])),
    ])]
    public array $student;

    #[OA\Property]
    public InterviewOptions $options;
}
