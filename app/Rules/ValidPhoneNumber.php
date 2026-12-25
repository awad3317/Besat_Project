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
            $fail('رقم الهاتف المدخل غير صحيح.');
            return;
        }

        $normalized = PhoneNormalizer::normalize((string) $value);

        if ($normalized === null || $normalized === '' || ! ctype_digit($normalized)) {
            $fail('رقم الهاتف المدخل غير صحيح، يرجى إدخال أرقام فقط.');
            return;
        }

        $length = strlen($normalized);

        // أرقام اليمن (967 + 9 أرقام تبدأ بـ 7 = 12 خانة)
        if (str_starts_with($normalized, '967')) {
            if ($length > 12) {
                $fail('رقم الهاتف المدخل طويل جداً، يجب أن يتكون من 9 أرقام فقط بعد مفتاح الدولة.');
                return;
            }

            if ($length < 12) {
                $fail('رقم الهاتف المدخل قصير جداً، يجب أن يتكون من 9 أرقام بعد مفتاح الدولة.');
                return;
            }

            if (! preg_match('/^9677[01378]\d{7}$/', $normalized)) {
                $fail('رقم الهاتف المدخل غير صحيح، يرجى التأكد من الرقم والمحاولة مرة أخرى.');
                return;
            }

            return;
        }

        // الأرقام الدولية الأخرى (10 إلى 15 خانة)
        if ($length > 15) {
            $fail('رقم الهاتف المدخل طويل جداً، يرجى التحقق من الرقم.');
            return;
        }

        if ($length < 10) {
            $fail('رقم الهاتف المدخل قصير جداً، يرجى التحقق من الرقم.');
            return;
        }
    }
}
