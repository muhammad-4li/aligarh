<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `ratings` is null when the student is not rated for the month. */
#[OA\Schema(component: 'ReviewStudent', required: ['id', 'name', 'gr_no', 'photo_url', 'ratings', 'comment'])]
class ReviewStudent
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public ?string $gr_no;

    #[OA\Property]
    public ?string $photo_url;

    #[OA\Property]
    public ?ReviewRatings $ratings;

    #[OA\Property]
    public ?string $comment;
}
