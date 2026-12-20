<?php

namespace App\Http\Middleware;

use Closure;
use Auth;
// use Illuminate\Http\Request;

class AuthActive
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {

        if($request->user()->active == false){
            if ($request->ajax() || $request->wantsJson()) {
                // API token users (mobile apps) lose their token; session users are logged out.
                if (method_exists($request->user(), 'token') && $request->user()->token()) {
                    $request->user()->token()->delete();
                } else {
                    Auth::guard('web')->logout();
                }
                return response()->json(['error'=>'unauthorized', 'msg' => 'You must be Active to login'], 401);
            } else {
                Auth::logout();
                return redirect('login')
                ->withErrors([
                    'invalid' => 'You must be Active to login',
                    ]);
            }
        }

        return $next($request);
    }
}
