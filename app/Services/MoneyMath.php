<?php

namespace App\Services;

use InvalidArgumentException;

final class MoneyMath
{
    public const MAX_CENTS = 999_999_999_999_999;

    public static function cents(string|int|float $amount): int
    {
        $value = trim((string) $amount);
        if (! preg_match('/^(\d{1,13})(?:\.(\d{1,2}))?$/', $value, $parts)) {
            throw new InvalidArgumentException('مبلغ باید حداکثر دو رقم اعشار داشته باشد.');
        }
        $cents = ((int) $parts[1] * 100) + (int) str_pad($parts[2] ?? '', 2, '0');
        if ($cents > self::MAX_CENTS) {
            throw new InvalidArgumentException('مبلغ از سقف قابل ذخیره بیشتر است.');
        }

        return $cents;
    }

    public static function hundredths(string|int|float $quantity): int
    {
        $value = trim((string) $quantity);
        if (! preg_match('/^(\d{1,8})(?:\.(\d{1,2}))?$/', $value, $parts)) {
            throw new InvalidArgumentException('تعداد باید حداکثر دو رقم اعشار داشته باشد.');
        }

        return ((int) $parts[1] * 100) + (int) str_pad($parts[2] ?? '', 2, '0');
    }

    public static function lineTotalCents(int $quantityHundredths, int $unitPriceCents): int
    {
        if ($unitPriceCents > 0 && $quantityHundredths > intdiv((self::MAX_CENTS * 100) - 50, $unitPriceCents)) {
            throw new InvalidArgumentException('جمع ردیف از سقف قابل ذخیره بیشتر است.');
        }

        return intdiv(($quantityHundredths * $unitPriceCents) + 50, 100);
    }

    public static function decimal(int $cents): string
    {
        if ($cents < 0) {
            throw new InvalidArgumentException('برای مبلغ منفی از نوع داده مناسب استفاده کنید.');
        }

        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
