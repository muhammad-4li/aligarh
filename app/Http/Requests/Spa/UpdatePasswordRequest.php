<?php

namespace App\Http\Requests\Spa;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class UpdatePasswordRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'current_password:web'],
            'password' => ['required', 'confirmed', 'max:255', Password::min(8), 'different:current_password'],
        ];
    }
}
