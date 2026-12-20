<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'NoticeListResponse', required: ['data'])]
class NoticeListResponse
{
    #[OA\Schema\Items(ref: Notice::class)]
    public array $data;
}
