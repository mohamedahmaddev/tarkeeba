<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A form submitted in under two seconds was filled by a script, not a person.
 */
class HumanTiming implements ValidationRule
{
    public function __construct(private readonly int $minimumSeconds = 2) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value)) {
            $fail(__('site.errors.spam_suspected'));

            return;
        }

        if ((time() - (int) $value) < $this->minimumSeconds) {
            $fail(__('site.errors.spam_suspected'));
        }
    }
}
