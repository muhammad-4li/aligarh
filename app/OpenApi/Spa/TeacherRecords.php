<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** Records kept. A part the school does not use, or that is not due, is null. */
#[OA\Schema(component: 'TeacherRecords', required: ['percent', 'marks', 'quizzes', 'reviews'])]
class TeacherRecords
{
    #[OA\Property]
    public ?float $percent;

    #[OA\Property]
    public ?MarksRecord $marks;

    #[OA\Property]
    public ?QuizzesRecord $quizzes;

    #[OA\Property]
    public ?ReviewsRecord $reviews;
}
