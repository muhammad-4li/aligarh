<?php

namespace App\Http\Requests\Spa\Students;

use App\Model\Classe;
use App\Model\Section;
use App\Model\Student;
use App\Services\Students\StudentAdmission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AdmitStudentRequest extends FormRequest
{
    use StudentDetailsRules;

    public function authorize(): bool
    {
        return true; // permission.route:students.add on the route
    }

    public function rules(): array
    {
        return $this->detailRules() + $this->classRules() + [
            'gr_number' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9]+$/'],
            'tuition_fee' => ['required', 'integer', 'min:0', 'max:10000000'],
            'late_fee' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'discount' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'additional_fees' => ['array', 'max:20'],
            'additional_fees.*.name' => ['required', 'string', 'max:256', 'distinct:ignore_case'],
            'additional_fees.*.amount' => ['required', 'integer', 'min:0', 'max:10000000'],
            'additional_fees.*.one_time' => ['boolean'],
            'additional_fees.*.active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return $this->detailMessages() + [
            'gr_number.regex' => 'Use letters and numbers only.',
            'additional_fees.*.name.required' => 'Give the fee a name.',
            'additional_fees.*.name.distinct' => 'Two fees have the same name.',
            'additional_fees.*.amount.required' => 'Enter the amount.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $gr = StudentAdmission::grNumber(Classe::findOrFail($this->integer('class_id')), Section::findOrFail($this->integer('section_id')), (string) $this->input('gr_number'));
                $holder = Student::query()->where('gr_no', $gr)->first(['id', 'name']);
                if ($holder) {
                    $validator->errors()->add('gr_number', "GR number {$gr} is already used by {$holder->name}.");
                }

                $total = (int) $this->input('tuition_fee') + collect($this->input('additional_fees', []))->where('active', true)->sum(fn ($fee) => (int) $fee['amount']);
                if ((int) $this->input('discount') > $total) {
                    $validator->errors()->add('discount', 'The discount cannot be more than the total fee.');
                }
            },
        ];
    }
}
