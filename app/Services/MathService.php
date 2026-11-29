<?php

declare(strict_types=1);

namespace App\Services;

final class MathService
{
    public static function money(float $value): string
    {
        return number_format($value, 2, '.', '');
    }

    public static function roundMoney(float $value): float
    {
        return round($value, 2, PHP_ROUND_HALF_UP);
    }

    public static function percent(float $value): float
    {
        return (float) number_format($value, 8, '.', '');
    }
}
