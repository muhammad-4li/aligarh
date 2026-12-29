<?php

namespace App\Http\Requests\Spa\Students;

use App\Rules\PhoneNumber;
use Illuminate\Validation\Rule;

/** Fields shared by admitting and editing a student. */
trait StudentDetailsRules
{
    /** @return array<string, mixed> */
    protected function detailRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:256'],
            'father_name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::in(['Male', 'Female'])],
            'date_of_birth' => ['required', 'date_format:Y-m-d', 'before:today'],
            'place_of_birth' => ['nullable', 'string', 'max:512'],
            'religion' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:64', new PhoneNumber()],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1024'],
            'guardian_id' => ['required', 'integer', Rule::exists('guardians', 'id')],
            'guardian_relation' => ['required', 'string', 'max:255'],
            'date_of_admission' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after:date_of_birth'],
            'date_of_enrolled' => ['required', 'date_format:Y-m-d'],
            'receipt_no' => ['nullable', 'string', 'max:11'],
            'last_school' => ['nullable', 'string', 'max:1024'],
            'seeking_class' => ['nullable', 'string', 'max:32'],
        ];
    }

    /** @return array<string, mixed> */
    protected function classRules(): array
    {
        return [
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')],
            'section_id' => ['required', 'integer', Rule::exists('sections', 'id')->where('class_id', (int) $this->input('class_id'))],
        ];
    }

    /** @return array<string, string> */
    protected function detailMessages(): array
    {
        return [
            'date_of_birth.before' => 'The date of birth must be in the past.',
            'date_of_admission.before_or_equal' => 'The admission date cannot be in the future.',
            'date_of_admission.after' => 'The admission date must be after the date of birth.',
            'section_id.exists' => 'Choose a section of the selected class.',
            'guardian_id.required' => 'Choose the guardian, or add a new one.',
            'guardian_id.exists' => 'Choose the guardian, or add a new one.',
        ];
    }
}
