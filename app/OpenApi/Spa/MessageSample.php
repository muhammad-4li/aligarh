<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'MessageSample', required: ['name', 'message'])]
class MessageSample
{
    #[OA\Property]
    public string $name;

    #[OA\Property]
    public string $message;
}
