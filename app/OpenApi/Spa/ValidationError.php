<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ValidationError', required: ['message', 'errors'])]
class ValidationError
{
    #[OA\Schema(example: 'The login field is required.')]
    public string $message;

    /** Field name => list of messages. */
    #[OA\Schema(
        type: 'object',
        additionalProperties: new OA\Schema\AdditionalProperties(type: 'array', items: new OA\Schema\Items(type: 'string')),
        example: ['login' => ['The login field is required.']],
    )]
    #[OA\Property]
    public object $errors;
}
