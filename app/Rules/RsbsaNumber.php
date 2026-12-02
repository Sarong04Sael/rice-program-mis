<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class RsbsaNumber implements ValidationRule
{
    /**
     * Canonical RSBSA format: region-province-municipality-barangay-serial.
     */
    public const PATTERN = '/^\d{2}-\d{2}-\d{2}-\d{3}-\d{6}$/';

    public const EXAMPLE = '07-12-12-007-000000';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match(self::PATTERN, $value) !== 1) {
            $fail('The RSBSA number must follow the format '.self::EXAMPLE.'.');
        }
    }
}
