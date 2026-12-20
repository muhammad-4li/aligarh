<?php

namespace App\OpenApi\Mobile;

use OpenApi\Spec as OA;

/**
 * OpenAPI document for the guardian app and the TMS attendance app (/api/guardian, /api/tms),
 * generated from PHP attributes:
 *     php artisan l5-swagger:generate default
 * The response shapes are the ones the apps were built against, so they keep their old
 * mixed-case keys ("User", "Profile", "Students").
 */
#[OA\OpenApi(version: '3.1.0')]
#[OA\Info(
    title: 'Aligarh mobile API',
    version: '2.0.0',
    description: <<<'TXT'
        API for the guardian app (parents) and the TMS app (attendance by teachers and staff),
        on each school's own domain.

        Sign in with POST /guardian/login or POST /tms/login, then send the token as
        `Authorization: Bearer <token>`. A guardian token works only on /guardian endpoints
        and a TMS token only on /tms endpoints (403 otherwise).

        A guardian sees only their own children: another family's student answers 404,
        the same as a student that does not exist.
        TXT,
)]
#[OA\Server(url: '/api', description: 'The school\'s own domain')]
#[OA\Security\Requirement(scheme: 'bearerToken')]
#[OA\Security\Scheme(component: 'bearerToken', type: 'http', scheme: 'bearer', description: 'Token from POST /guardian/login or POST /tms/login')]
#[OA\Tag(name: 'Guardian', description: 'Guardian app: children, attendance, fees, exams, timetable and notices')]
#[OA\Tag(name: 'TMS', description: 'Attendance app for teachers and staff')]
#[OA\Components(responses: [
    new OA\Response(component: 'Unauthenticated', description: 'No token, or the token was signed out.', content: new OA\Schema(type: 'object', properties: ['message' => new OA\Schema(type: 'string', example: 'Unauthenticated.')])),
    new OA\Response(component: 'WrongApp', description: 'The token belongs to the other app, or the account was switched off.', content: new OA\Schema(type: 'object', properties: ['message' => new OA\Schema(type: 'string')])),
    new OA\Response(component: 'StudentNotFound', description: 'No such student among the guardian\'s children.', content: new OA\Schema(type: 'object', properties: ['message' => new OA\Schema(type: 'string', example: 'Student not found.')])),
    new OA\Response(component: 'ValidationFailed', description: 'Some fields are wrong.', content: new OA\Schema(type: 'object', properties: [
        'message' => new OA\Schema(type: 'string'),
        'errors' => new OA\Schema(type: 'object', additionalProperties: new OA\Schema(type: 'array', items: new OA\Schema(type: 'string'))),
    ])),
    new OA\Response(component: 'LoginRefused', description: 'Wrong user ID or password, or the account is switched off.', content: new OA\Schema(type: 'object', properties: [
        'error' => new OA\Schema(type: 'string', example: 'unauthorized'),
        'msg' => new OA\Schema(type: 'string', example: 'Invalid UserID or Password'),
    ])),
])]
class MobileApiSpec {}
