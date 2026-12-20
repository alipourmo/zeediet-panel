<?php

namespace App\Services;

class MobileNumber
{
    public static function digits(string $value): string
    {
        $digits = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹','٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
        $latin = ['0','1','2','3','4','5','6','7','8','9','0','1','2','3','4','5','6','7','8','9'];

        return str_replace($digits, $latin, trim($value));
    }

    public static function normalize(string $mobile): string
    {
        $mobile = self::digits($mobile);
        return preg_replace('/[\s()\-]/u', '', $mobile) ?? $mobile;
    }
}
