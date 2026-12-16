<?php

declare(strict_types=1);

namespace ArabicSupport\Tests\Support;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Runs a validation rule and returns the failure messages it produced.
 */
trait CollectsFailures
{
    /**
     * @return list<string>
     */
    private function failuresFor(ValidationRule $rule, mixed $value, string $attribute = 'field'): array
    {
        $messages = [];

        $fail = static function (string $message) use (&$messages): object {
            $messages[] = $message;

            return new class
            {
                public function translate(): static
                {
                    return $this;
                }
            };
        };

        // The fake closure returns a minimal object instead of Laravel's PotentiallyTranslatedString.
        // @phpstan-ignore-next-line
        $rule->validate($attribute, $value, Closure::fromCallable($fail));

        return $messages;
    }
}
