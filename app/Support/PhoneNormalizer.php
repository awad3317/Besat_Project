<?php

namespace App\Support;

class PhoneNormalizer
{
    /**
     * تنظيف وتوحيد رقم الهاتف ليصبح أرقاماً إنجليزية فقط بدون مسافات أو رموز.
     */
    public static function normalize(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        // 1. تحويل الأرقام العربية والفارسية إلى إنجليزية
        $phone = strtr($phone, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);

        // 2. إزالة كل ما ليس رقماً إنجليزياً (المسافات، +، -، الأقواس، والرموز المخفية من جهات الاتصال)
        $digits = preg_replace('/[^0-9]+/', '', $phone) ?? '';

        if ($digits === '') {
            return '';
        }

        // 3. إزالة البادئة الدولية 00
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        // 4. توحيد الصيغ اليمنية الشائعة إلى 9677xxxxxxxx
        if (preg_match('/^9670(7\d{8})$/', $digits, $m)) {
            $digits = '967' . $m[1];
        } elseif (preg_match('/^0(7\d{8})$/', $digits, $m)) {
            $digits = '967' . $m[1];
        } elseif (preg_match('/^(7\d{8})$/', $digits, $m)) {
            $digits = '967' . $m[1];
        }

        return $digits;
    }

    /**
     * التحقق من صحة الرقم بعد التوحيد.
     */
    public static function isValid(?string $phone): bool
    {
        $normalized = self::normalize($phone);

        if ($normalized === null || $normalized === '') {
            return false;
        }

        // الرقم اليمني: 12 خانة بالضبط تبدأ بـ 9677
        if (str_starts_with($normalized, '967')) {
            return (bool) preg_match('/^9677\d{8}$/', $normalized);
        }

        // الأرقام الدولية الأخرى (مثل المصري والسعودي): من 10 إلى 15 خانة
        return (bool) preg_match('/^\d{10,15}$/', $normalized);
    }
}
