<?php

namespace App\Http\Requests\Spa\Students;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class LeaveSchoolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // permission.route:students.leave on the route
    }

    public function rules(): array
    {
        $student = $this->route('student');

        return [
            'date_of_leaving' => ['required', 'date_format:Y-m-d', 'after_or_equal:' . $student->getRawOriginal('date_of_admission'), 'before_or_equal:today'],
            'cause_of_leaving' => ['nullable', 'string', 'max:1024'],
        ];
    }

    public function messages(): array
    {
        return [
            'date_of_leaving.after_or_equal' => 'The leaving date cannot be before the admission date.',
            'date_of_leaving.before_or_equal' => 'The leaving date cannot be in the future.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (! $this->route('student')->active) {
                    $validator->errors()->add('date_of_leaving', 'This student has already left the school.');
                }
            },
        ];
    }
}
