<?php

namespace App\Http\Requests\Spa\Enquiries;

use App\Rules\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** An admission enquiry: a family that visited or called about admission (D17: only the basics are required). */
class SaveEnquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // permission.route on the route
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'father_name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::in(['Male', 'Female'])],
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')],
            'phone' => ['required', 'string', 'max:64', new PhoneNumber()],
            'email' => ['nullable', 'email', 'max:255'],
            'date_of_visiting' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'date_of_birth' => ['nullable', 'date_format:Y-m-d', 'before:today'],
            'place_of_birth' => ['nullable', 'string', 'max:512'],
            'religion' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1024'],
            'last_school' => ['nullable', 'string', 'max:1024'],
            'seeking_class' => ['nullable', 'string', 'max:32'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'class_id.required' => 'Choose the class they want.',
            'phone.required' => 'Enter a phone number to call them back.',
            'date_of_visiting.before_or_equal' => 'The visit date cannot be in the future.',
            'date_of_birth.before' => 'The date of birth must be in the past.',
        ];
    }
}
