<?php

namespace Etdv\Wcms\Icons\Rules;

use Closure;
use Etdv\Wcms\Icons\IconRegistry;
use Illuminate\Contracts\Validation\ValidationRule;

final readonly class RegisteredIconKey implements ValidationRule
{
    public function __construct(
        private IconRegistry $icons,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! $this->icons->contains($value)) {
            $fail('The :attribute must be a registered icon key.');
        }
    }
}
