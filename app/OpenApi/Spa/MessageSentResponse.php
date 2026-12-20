<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'MessageSentResponse', required: ['data'])]
class MessageSentResponse
{
    #[OA\Property]
    public MessageSent $data;
}
