<?php

namespace App\Services;

class MoneyFormatter
{
    public static function format(string|int|null $amount): string
    {
        if ($amount === null || $amount === '') {
            return '—';
        }

        $amount = trim((string) $amount);
        if (! preg_match('/^([0-9]+)(?:\.([0-9]+))?$/', $amount, $parts)) {
            return '—';
        }

        $whole = ltrim($parts[1], '0') ?: '0';
        $fraction = rtrim(substr($parts[2] ?? '', 0, 2), '0');
        $whole = preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $whole) ?? $whole;

        return $whole.($fraction !== '' ? '.'.$fraction : '');
    }
}
