<?php

namespace App\Http\Controllers\Spa\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Spa\MeResource;
use App\Model\User;
use App\OpenApi\Spa\MeResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use OpenApi\Spec as OA;

/**
 * "Log in as" a staff user, for anyone whose role has `users.login.as` (D36). Only sign-ins shown on
 * the Users screen can be used: switched-on staff, never the developer account. The original user is
 * kept in the session so "Back to my account" returns without a password, and both steps are logged.
 * The classic screen let anyone with its permission become any user, the developer included (B44).
 */
class LoginAsController extends Controller
{
    public const SESSION_KEY = 'login_as.original_user_id';

    #[OA\Operation\Post(path: '/users/{id}/login-as', operationId: 'loginAsUser', summary: 'Sign in as another staff user', description: 'Needs `users.login.as`. The developer account, switched-off sign-ins and your own cannot be used.', tags: ['Administration'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Now signed in as that user', content: new OA\Schema\Ref(MeResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function store(Request $request, int $id): MeResource
    {
        $actor = $request->user();
        $target = User::query()->notDeveloper()->staff()->findOrFail($id);

        if ($request->session()->has(self::SESSION_KEY)) {
            throw ValidationException::withMessages(['user' => 'Go back to your own account first.']);
        }
        if ($target->id === $actor->id) {
            throw ValidationException::withMessages(['user' => 'This is your own sign-in.']);
        }
        if (! $target->active) {
            throw ValidationException::withMessages(['user' => 'This sign-in is switched off.']);
        }

        Auth::guard('web')->login($target);
        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, $actor->id);
        Log::info('Log in as: user started acting as another user', ['tenant' => tenancy()->tenant?->getTenantKey(), 'by' => $actor->id, 'as' => $target->id]);

        return new MeResource($target);
    }

    #[OA\Operation\Post(path: '/me/back', operationId: 'backToMyAccount', summary: 'Stop acting as another user and return to your own account', tags: ['Me'])]
    #[OA\Response(response: 200, description: 'Back in your own account', content: new OA\Schema\Ref(MeResponse::class))]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function back(Request $request): MeResource
    {
        $originalId = $request->session()->get(self::SESSION_KEY);
        $original = $originalId ? User::query()->find($originalId) : null;
        if (! $original) {
            throw ValidationException::withMessages(['user' => 'You are already in your own account.']);
        }

        $as = $request->user()->id;
        $request->session()->forget(self::SESSION_KEY);
        if (! $original->active) {
            // The original sign-in was switched off meanwhile: sign out instead of returning to it.
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            throw ValidationException::withMessages(['user' => 'Your own sign-in has been switched off.']);
        }

        Auth::guard('web')->login($original);
        $request->session()->regenerate();
        Log::info('Log in as: user returned to their own account', ['tenant' => tenancy()->tenant?->getTenantKey(), 'by' => $original->id, 'as' => $as]);

        return new MeResource($original);
    }
}
