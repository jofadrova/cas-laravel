<?php

namespace App\Correspondencia\Rules;

use App\Correspondencia\Services\CitePatternRenderer;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use InvalidArgumentException;

class ValidCitePattern implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            app(CitePatternRenderer::class)->validate((string) $value);
        } catch (InvalidArgumentException $exception) {
            $fail($exception->getMessage());
        }
    }
}
