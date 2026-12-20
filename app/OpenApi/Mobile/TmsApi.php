<?php

namespace App\OpenApi\Mobile;

use OpenApi\Spec as OA;

/** TMS (attendance app) operations (App\Http\Controllers\Api\TMS). */
class TmsApi
{
    #[OA\Operation\Post(path: '/tms/login', operationId: 'tmsLogin', summary: 'Sign in as a teacher or employee', tags: ['TMS'], security: [])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref('#/components/schemas/LoginInput'))]
    #[OA\Response(response: 200, description: 'Signed in', content: new OA\Schema(type: 'object', properties: [
        'User' => new OA\Schema\Ref('#/components/schemas/User'),
        'token' => new OA\Schema(type: 'string'),
    ]))]
    #[OA\Response(response: 401, ref: '#/components/responses/LoginRefused')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function login() {}

    #[OA\Operation\Post(path: '/tms/logout', operationId: 'tmsLogout', summary: 'Sign out this token', tags: ['TMS'])]
    #[OA\Response(response: 200, description: 'Signed out', content: new OA\Schema(type: 'object', properties: ['msg' => new OA\Schema(type: 'string', example: 'Logout')]))]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    public function logout() {}

    #[OA\Operation\Get(path: '/tms/user', operationId: 'tmsUser', summary: 'The signed-in teacher or employee', tags: ['TMS'])]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema(type: 'object', properties: ['User' => new OA\Schema\Ref('#/components/schemas/User')]))]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    #[OA\Response(response: 403, ref: '#/components/responses/WrongApp')]
    public function user() {}

    #[OA\Operation\Post(path: '/tms/attendance', operationId: 'tmsAttendance', summary: 'Mark a student, teacher or employee present today', description: 'Used when a card or code is scanned. Marking again on the same day changes nothing.', tags: ['TMS'])]
    #[OA\RequestBody(required: true, content: new OA\Schema(type: 'object', required: ['type', 'id'], properties: [
        'type' => new OA\Schema(type: 'string', enum: ['student', 'teacher', 'employee']),
        'id' => new OA\Schema(type: 'integer'),
    ]))]
    #[OA\Response(response: 200, description: 'Marked present', content: new OA\Schema\Ref('#/components/schemas/AttendanceMark'))]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    #[OA\Response(response: 403, ref: '#/components/responses/WrongApp')]
    #[OA\Response(response: 422, description: 'Wrong type or id, or the student is not studying', content: new OA\Schema(type: 'object'))]
    public function attendance() {}

    #[OA\Operation\Post(path: '/tms/cachedata', operationId: 'tmsSync', summary: 'Send scans saved while offline', description: 'Everyone listed is marked present today. Items that cannot be read are skipped.', tags: ['TMS'])]
    #[OA\RequestBody(required: true, content: new OA\Schema(type: 'object', required: ['data'], properties: [
        'data' => new OA\Schema(type: 'array', description: 'Each item is {"type": "student", "id": 1}, as an object or as a JSON string', items: new OA\Schema(oneOf: [
            new OA\Schema(type: 'string', example: '{"type":"student","id":1}'),
            new OA\Schema(type: 'object', properties: ['type' => new OA\Schema(type: 'string', enum: ['student', 'teacher', 'employee']), 'id' => new OA\Schema(type: 'integer')]),
        ])),
    ]))]
    #[OA\Response(response: 200, description: 'Synced', content: new OA\Schema(type: 'object', properties: [
        'msg' => new OA\Schema(type: 'string', example: 'Sync Successfull'),
        'saved' => new OA\Schema(type: 'integer'),
        'skipped' => new OA\Schema(type: 'integer'),
    ]))]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    #[OA\Response(response: 403, ref: '#/components/responses/WrongApp')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function sync() {}
}
