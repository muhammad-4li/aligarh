<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** Money is a decimal string with two places, never a float. */
#[OA\Schema(component: 'Money', type: 'string', pattern: '^-?\d+\.\d{2}$', example: '1500.00')]
class Money {}
