<?php

namespace App\Http\Requests\Spa\Students;

use App\Services\Files\Images;
use Illuminate\Foundation\Http\FormRequest;

class StudentPhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // permission.route on the route
    }

    public function rules(): array
    {
        return ['photo' => Images::rules('photo')];
    }

    public function messages(): array
    {
        return Images::messages('photo', 'photo');
    }
}
