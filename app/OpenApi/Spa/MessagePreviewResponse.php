<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'MessagePreviewResponse', required: ['data'])]
class MessagePreviewResponse
{
    #[OA\Property]
    public MessagePreview $data;
}
