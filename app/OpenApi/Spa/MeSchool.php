<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'MeSchool', required: ['id', 'name', 'title', 'logo_url', 'date_format', 'time_format'])]
class MeSchool
{
    #[OA\Schema(example: 'demo')]
    public string $id;

    #[OA\Property]
    public ?string $name;

    #[OA\Property]
    public ?string $title;

    #[OA\Schema(format: 'uri')]
    public ?string $logo_url;

    #[OA\Schema(description: 'For the letterhead on printed pages')]
    public ?string $address;

    #[OA\Property]
    public ?string $phone;

    #[OA\Property]
    public ?string $email;

    #[OA\Schema(description: 'How the school shows dates (dayjs pattern).', example: 'D MMM YYYY')]
    public string $date_format;

    #[OA\Schema(description: 'How the school shows times (dayjs pattern).', example: 'h:mm A')]
    public string $time_format;
}
