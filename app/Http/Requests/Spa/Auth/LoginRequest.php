<?php

namespace App\Http\Requests\Spa\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:255'],      // user name or email
            'password' => ['required', 'string', 'max:255'],   // no upper limit of 12 any more (B11)
            'remember' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['login' => 'user name or email'];
    }
}
