<?php

namespace App\Http\Controllers\Spa\V1;

use App\Http\Controllers\Controller;
use App\OpenApi\Spa\MeResponse;
use App\OpenApi\Spa\Message;
use App\Http\Requests\Spa\Auth\LoginRequest;
use App\Http\Requests\Spa\Auth\ResetPasswordRequest;
use App\Http\Resources\Spa\MeResource;
use App\Model\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use OpenApi\Spec as OA;

/**
 * Session (cookie) login for the SPA, which is served from the school's own domain.
 * Same rules as the legacy login: user name or email, active staff accounts only.
 */
class AuthController extends Controller
{
    /** User types that may use the staff screens (guardians use the mobile app). */
    private const STAFF_TYPES = ['employee', 'teacher'];

    #[OA\Operation\Post(path: '/auth/login', operationId: 'login', summary: 'Sign in with user name or email', tags: ['Auth'], security: [])]
    #[OA\RequestBody(required: true, content: new OA\MediaType\Json(
        required: ['login', 'password'],
        properties: [
            new OA\Property(property: 'login', schema: new OA\Schema(type: 'string', description: 'User name or email', example: 'admin')),
            new OA\Property(property: 'password', schema: new OA\Schema(type: 'string', format: 'password')),
            new OA\Property(property: 'remember', schema: new OA\Schema(type: 'boolean')),
        ],
    ))]
    #[OA\Response(response: 200, description: 'Signed in; the session cookie is set.', content: new OA\Schema\Ref(MeResponse::class))]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    #[OA\Response(response: 429, ref: '#/components/responses/TooManyRequests')]
    public function login(LoginRequest $request): MeResource
    {
        $login = $request->string('login')->trim()->toString();
        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'name';

        $user = User::where($field, $login)->first();

        if (! $user || ! Hash::check($request->input('password'), $user->password)
            || ! in_array($user->user_type, self::STAFF_TYPES, true)) {
            throw ValidationException::withMessages(['login' => __('auth.failed')]);
        }

        if (! $user->active) {
            throw ValidationException::withMessages(['login' => 'This account is not active.']);
        }

        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return new MeResource($user);
    }

    #[OA\Operation\Post(path: '/auth/logout', operationId: 'logout', summary: 'Sign out', tags: ['Auth'])]
    #[OA\Response(response: 204, description: 'Signed out.')]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    /** Always the same answer, so the form cannot be used to find out which emails exist. */
    #[OA\Operation\Post(path: '/auth/forgot-password', operationId: 'forgotPassword', summary: 'Email a password reset link', tags: ['Auth'], security: [])]
    #[OA\RequestBody(required: true, content: new OA\MediaType\Json(
        required: ['email'],
        properties: [new OA\Property(property: 'email', schema: new OA\Schema(type: 'string', format: 'email'))],
    ))]
    #[OA\Response(response: 200, description: 'Same answer whether or not the email exists.', content: new OA\Schema\Ref(Message::class))]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    #[OA\Response(response: 429, ref: '#/components/responses/TooManyRequests')]
    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email', 'max:255']]);

        Password::sendResetLink($request->only('email'));

        return response()->json(['message' => __('passwords.sent')]);
    }

    #[OA\Operation\Post(path: '/auth/reset-password', operationId: 'resetPassword', summary: 'Set a new password with the emailed token', tags: ['Auth'], security: [])]
    #[OA\RequestBody(required: true, content: new OA\MediaType\Json(
        required: ['token', 'email', 'password', 'password_confirmation'],
        properties: [
            new OA\Property(property: 'token', schema: new OA\Schema(type: 'string')),
            new OA\Property(property: 'email', schema: new OA\Schema(type: 'string', format: 'email')),
            new OA\Property(property: 'password', schema: new OA\Schema(type: 'string', format: 'password', minLength: 8)),
            new OA\Property(property: 'password_confirmation', schema: new OA\Schema(type: 'string', format: 'password')),
        ],
    ))]
    #[OA\Response(response: 200, description: 'Password changed.', content: new OA\Schema\Ref(Message::class))]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    #[OA\Response(response: 429, ref: '#/components/responses/TooManyRequests')]
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => Hash::make($password)])->save();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return response()->json(['message' => __($status)]);
    }
}
