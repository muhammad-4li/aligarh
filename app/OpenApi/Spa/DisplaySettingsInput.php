<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** Choose how dates and times are shown. */
#[OA\Schema(component: 'DisplaySettingsInput', required: ['date_format', 'time_format'])]
class DisplaySettingsInput
{
    #[OA\Schema(enum: ['D MMM YYYY', 'D MMMM YYYY', 'DD/MM/YYYY', 'DD-MM-YYYY', 'DD.MM.YYYY', 'MM/DD/YYYY', 'MMM D, YYYY', 'YYYY-MM-DD'], example: 'D MMM YYYY')]
    public string $date_format;

    #[OA\Schema(enum: ['h:mm A', 'HH:mm'], example: 'h:mm A')]
    public string $time_format;
}
