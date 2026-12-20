<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `tokens` lists, for each audience, the details a message can fill in, written in braces like {student_name}. */
#[OA\Schema(component: 'MessageSetup', required: ['channels', 'tokens'])]
class MessageSetup
{
    #[OA\Property]
    public MessageChannels $channels;

    #[OA\Schema(type: 'object', additionalProperties: new OA\Schema(type: 'array', items: new OA\Schema(type: 'string')), example: ['students' => ['student_name', 'class_name']])]
    public array $tokens;
}
