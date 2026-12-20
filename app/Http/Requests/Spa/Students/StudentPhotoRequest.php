<?php

namespace App\Http\Requests\Spa\Students;

use Illuminate\Foundation\Http\FormRequest;

class StudentPhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // permission.route on the route
    }

    public function rules(): array
    {
        return ['photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192']];
    }

    public function messages(): array
    {
        return [
            'photo.mimes' => 'Choose a JPG, PNG or WebP picture.',
            'photo.max' => 'The picture must be 8 MB or smaller.',
        ];
    }
}
