<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** Error responses shared by every operation (referenced as #/components/responses/...). */
#[OA\Components(responses: [
    new OA\Response(component: 'Unauthenticated', description: 'Not signed in, or the account was switched off.', content: new OA\Schema\Ref(Message::class)),
    new OA\Response(component: 'Forbidden', description: 'The role, or the school\'s modules, do not allow this.', content: new OA\Schema\Ref(Message::class)),
    new OA\Response(component: 'ValidationFailed', description: 'Some fields are wrong.', content: new OA\Schema\Ref(ValidationError::class)),
    new OA\Response(component: 'TooManyRequests', description: 'Too many tries; wait a minute.', content: new OA\Schema\Ref(Message::class)),
])]
class Responses {}
