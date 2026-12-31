<?php

namespace Etdv\Wcms\Twill\Capsules\Menus\Rules;

use Closure;
use Etdv\Wcms\Twill\Capsules\Menus\Support\MenuUrlPolicy;
use Illuminate\Contracts\Validation\ValidationRule;

final readonly class SafeMenuUrl implements ValidationRule
{
    public function __construct(
        private MenuUrlPolicy $policy,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! $this->policy->accepts($value)) {
            $fail('The :attribute must be a safe relative, HTTP(S), mail, telephone, or fragment URL.');
        }
    }
}
