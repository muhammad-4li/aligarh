<?php

namespace App\Rules;

use App\Support\Phone;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PhoneNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $problem = is_scalar($value) ? Phone::problem((string) $value) : 'Enter a phone number.';
        if ($problem !== null) {
            $fail($problem);
        }
    }
}
