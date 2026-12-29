<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A CNIC with its 13 digits, or a passport or other number, which has letters. */
class IdCardNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $text = is_scalar($value) ? (string) $value : '';
        if (! preg_match('/[a-z]/i', $text) && strlen((string) preg_replace('/\D/', '', $text)) !== 13) {
            $fail('A CNIC has 13 digits, e.g. 42101-1234567-1.');
        }
    }
}
