<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Requests;
use Auth;
use App\Model\User;

class UserController extends Controller {

  protected $PostLoginData, $LoginUserIDKey;

  Public function PostLogin(Request $request){

   $this->LoginUserIDKey = filter_var($request->input('userid'), FILTER_VALIDATE_EMAIL) ? 'email' : 'name';
    // $this->LoginUserIDKey = 'name';
    $request->merge([$this->LoginUserIDKey => $request->input('userid')]);
    $this->PostLoginData = [$this->LoginUserIDKey => $request->input($this->LoginUserIDKey), 'password' => $request->input('password')];

    $this->ValidateLogin($request);


    // Attempt to find the user
    $user = User::where($this->LoginUserIDKey, $request->input('userid'))->first();
    if ($user && !$user->active) {
        return redirect()->back()->withInput()
            ->withErrors([
                'invalid' => 'You must be Active to login',
            ]);
      }

    if (Auth::attempt($this->PostLoginData)) {
      $user = Auth::user();

      if ($user->user_type == 'employee' || $user->user_type == 'teacher') {
              // Only a page of this site: an address from the form could send people to another site (open redirect).
              return redirect($this->safeRedirect($request->input('redirect')))->with([
                  'toastrmsg' => [
                      'type' => 'success',
                      'title'  => 'Welcome to ALIGARH',
                      'msg' => 'School management system'
                  ],
                  'script' => 'http://facebook.com/hashmanagement'
              ]);
          }
    }
      
      return redirect()->back()->withInput()
      ->withErrors([
        'invalid' => 'Invalid UserID OR Password',
          ]);
  }

  protected function ValidateLogin(Request $request){
          $this->validate($request, [
            $this->LoginUserIDKey => 'required|min:4|max:255',
            'password' => 'required|min:6|max:255',
          ],
          [
            $this->LoginUserIDKey.'.required' => 'UserID is Required',
            'password.required' => 'Password is Required',
          ]
        );
  }

  public function LogOut(){
    Auth::logout();
    return redirect('login');
  }

  public function GetLogin(){
    return view('login');
  }


  /** A path on this site ("/students?page=2"), or the dashboard. Never another host, "//host" or "javascript:". */
  private function safeRedirect(mixed $target): string
  {
    if (! is_string($target) || $target === '') {
      return 'dashboard';
    }
    $base = rtrim(url('/'), '/');
    if (str_starts_with($target, $base . '/')) {
      $target = substr($target, strlen($base));
    }

    return preg_match('#^/(?![/\\\\])[^\\s]*$#', $target) ? $target : 'dashboard';
  }
}
