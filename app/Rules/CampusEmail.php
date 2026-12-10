<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class CampusEmail implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $domain = config('campus.email_domain');

        if (! is_string($value) || ! preg_match('/^[^@\s]+@'.preg_quote($domain, '/').'$/i', $value)) {
            $fail("Use your campus email ending in @{$domain}.");
        }
    }
}
