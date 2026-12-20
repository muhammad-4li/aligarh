<?php

namespace App\Http\Requests\Spa\Students;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentRequest extends FormRequest
{
    use StudentDetailsRules;

    public function authorize(): bool
    {
        return true; // permission.route:students.edit on the route
    }

    public function rules(): array
    {
        $student = $this->route('student');

        // The GR number stays as given at admission (D15); it can still be corrected by hand.
        $rules = $this->detailRules() + [
            'gr_no' => ['required', 'string', 'max:64', Rule::unique('students', 'gr_no')->ignore($student->id)],
        ];

        if ($this->has('class_id') || $this->has('section_id')) {
            $rules += $this->classRules();
        }

        return $rules;
    }

    public function messages(): array
    {
        return $this->detailMessages() + ['gr_no.unique' => 'Another student already has this GR number.'];
    }
}
