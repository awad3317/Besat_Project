<?php

namespace App\Rules;

use App\Support\PhoneNormalizer;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidPhoneNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) && ! is_numeric($value)) {
            $fail('صيغة رقم الهاتف غير صالحة.');
            return;
        }

        if (! PhoneNormalizer::isValid((string) $value)) {
            $fail('رقم الهاتف غير صالح. يجب أن يكون الرقم اليمني مكوناً من 9 أرقام تبدأ بـ 7، أو رقماً دولياً صحيحاً بدون مسافات.');
        }
    }
}
