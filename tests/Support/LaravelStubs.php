<?php

declare(strict_types=1);

namespace Illuminate\Contracts\Validation {
    use Closure;

    interface ValidationRule
    {
        /**
         * @param  Closure(string, string|null=): mixed  $fail
         */
        public function validate(string $attribute, mixed $value, Closure $fail): void;
    }
}
