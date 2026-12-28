<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StaffAppraisals', required: ['person', 'own', 'points', 'appraisals'])]
class StaffAppraisals
{
    #[OA\Property]
    public IdName $person;

    #[OA\Schema(description: 'The signed-in user, who cannot appraise themselves')]
    public bool $own;

    #[OA\Schema\Items(ref: ReviewPoint::class)]
    public array $points;

    #[OA\Schema\Items(ref: StaffAppraisal::class)]
    public array $appraisals;
}
