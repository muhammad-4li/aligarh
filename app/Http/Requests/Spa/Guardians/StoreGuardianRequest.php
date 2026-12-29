<?php

namespace App\Http\Requests\Spa\Guardians;

use App\Rules\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class StoreGuardianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // permission.route:guardian.add on the route
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32', new PhoneNumber()],
            'email' => ['nullable', 'email', 'max:255'],
            'profession' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:2048'],
            'income' => ['nullable', 'integer', 'min:0', 'max:9999999999'],
        ];
    }
}
