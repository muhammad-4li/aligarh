<?php

namespace App\Http\Controllers\Spa\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Spa\UpdateAcademicSessionRequest;
use App\Http\Requests\Spa\UpdatePasswordRequest;
use App\Http\Resources\Spa\MeResource;
use App\OpenApi\Spa\MeResponse;
use App\OpenApi\Spa\Message;
use App\Services\Files\Photos;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use OpenApi\Spec as OA;
use Symfony\Component\HttpFoundation\Response;

/** The logged-in user's own account: profile, working session, password. */
class MeController extends Controller
{
    #[OA\Operation\Get(path: '/me', operationId: 'me', summary: 'The signed-in user, school, session and permissions', tags: ['Me'])]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(MeResponse::class))]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    public function show(): MeResource
    {
        return new MeResource(request()->user());
    }

    #[OA\Operation\Get(path: '/me/photo', operationId: 'myPhoto', summary: 'The photo of the teacher or employee this sign-in belongs to', tags: ['Me'])]
    #[OA\Response(response: 200, description: 'The image', content: [new OA\MediaType(mediaType: 'image/*')])]
    #[OA\Response(response: 404, description: 'No photo')]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    public function photo(Photos $photos): Response
    {
        return $photos->response(MeResource::person(request()->user())['photo'] ?? null);
    }

    #[OA\Operation\Put(path: '/me/academic-session', operationId: 'updateAcademicSession', summary: 'Switch the academic session the user works in (permission user-settings.change.session)', tags: ['Me'])]
    #[OA\RequestBody(required: true, content: new OA\MediaType\Json(
        required: ['academic_session_id'],
        properties: [new OA\Property(property: 'academic_session_id', schema: new OA\Schema(type: 'integer', description: 'One of the user\'s academic_sessions'))],
    ))]
    #[OA\Response(response: 200, description: 'Switched.', content: new OA\Schema\Ref(MeResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function updateAcademicSession(UpdateAcademicSessionRequest $request): MeResource
    {
        $user = $request->user();
        $user->academic_session = $request->integer('academic_session_id');
        $user->save();

        return new MeResource($user);
    }

    #[OA\Operation\Put(path: '/me/password', operationId: 'updatePassword', summary: 'Change the user\'s own password (permission user-settings.password.update)', tags: ['Me'])]
    #[OA\RequestBody(required: true, content: new OA\MediaType\Json(
        required: ['current_password', 'password', 'password_confirmation'],
        properties: [
            new OA\Property(property: 'current_password', schema: new OA\Schema(type: 'string', format: 'password')),
            new OA\Property(property: 'password', schema: new OA\Schema(type: 'string', format: 'password', minLength: 8)),
            new OA\Property(property: 'password_confirmation', schema: new OA\Schema(type: 'string', format: 'password')),
        ],
    ))]
    #[OA\Response(response: 200, description: 'Password changed.', content: new OA\Schema\Ref(Message::class))]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    #[OA\Response(response: 403, description: 'The role does not include "user-settings.password.update", or it is the shared demo account.', content: new OA\Schema\Ref(Message::class))]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        $user = $request->user();

        if ($user->name === 'demo') {
            abort(403, __('modules.common_demo_restriction'));
        }

        $user->forceFill(['password' => Hash::make($request->input('password'))])->save();

        return response()->json(['message' => __('modules.common_password_change_success')]);
    }
}
