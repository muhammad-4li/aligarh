<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'NoticeResponse', required: ['data'])]
class NoticeResponse
{
    #[OA\Property]
    public Notice $data;
}
