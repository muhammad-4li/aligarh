<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StaffMemberResponse', required: ['data'])]
class StaffMemberResponse
{
    #[OA\Property]
    public StaffMember $data;
}
