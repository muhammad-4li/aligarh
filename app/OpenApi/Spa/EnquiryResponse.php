<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'EnquiryResponse', required: ['data'])]
class EnquiryResponse
{
    #[OA\Property]
    public Enquiry $data;
}
