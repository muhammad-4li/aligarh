<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'NotificationSettingsInput', required: ['alerts'])]
class NotificationSettingsInput
{
    #[OA\Schema\Items(ref: AlertSettingInput::class)]
    public array $alerts;
}
