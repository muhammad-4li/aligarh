<?php

namespace App\Http\Requests\Spa;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAcademicSessionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            // Only a session this user is allowed to work in.
            'academic_session_id' => [
                'required', 'integer',
                Rule::in(array_map('intval', (array) $this->user()->allow_session)),
                Rule::exists('academic_sessions', 'id'),
            ],
        ];
    }

    public function messages(): array
    {
        return ['academic_session_id.in' => __('modules.common_session_change_error')];
    }
}
