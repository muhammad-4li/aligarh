<?php

namespace App\Http\Middleware;

use App\Support\Permissions;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware for the SPA API: ->middleware('permission.route:students.index').
 * Uses the same permission names (legacy route names) as the old screens, so the
 * roles each school has set up keep working. Unknown permissions are refused.
 */
class EnsurePermission
{
    public function __construct(private Permissions $permissions) {}

    public function handle(Request $request, Closure $next, string ...$any): Response
    {
        $user = $request->user();

        foreach ($any as $permission) {
            if ($user && $this->permissions->allows($user, $permission)) {
                return $next($request);
            }
        }

        abort(403, __('messages.error_permission_denied'));
    }
}
