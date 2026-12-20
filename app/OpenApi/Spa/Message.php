<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'Message', required: ['message'])]
class Message
{
    #[OA\Schema(example: 'Done.')]
    public string $message;
}
