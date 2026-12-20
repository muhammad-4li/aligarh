<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'MessageSent', required: ['queued', 'without_contact'])]
class MessageSent
{
    #[OA\Property]
    public int $queued;

    #[OA\Property]
    public int $without_contact;
}
