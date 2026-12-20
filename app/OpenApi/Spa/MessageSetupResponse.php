<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'MessageSetupResponse', required: ['data'])]
class MessageSetupResponse
{
    #[OA\Property]
    public MessageSetup $data;
}
