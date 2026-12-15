<?php

namespace App\Support;

/**
 * Decimal-safe arithmetic on plain numeric strings for money. Uses bcmath (loaded in every SixScope
 * environment); without it each operation falls back to floats rounded to 8 places, which is exact for
 * the rupiah amounts SixScope handles (well under 2^53 at 2 decimals) but not bit-identical in rounding ties.
 *
 * Intermediate results keep SCALE (8) places; money is rounded to its final places with round(), half away from zero.
 */
final class Decimal
{
    public const SCALE = 8;

    /**
     * Normalises an int, float or numeric string to a plain decimal string (no exponent).
     */
    public static function of(int|float|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '0';
        }

        if (is_float($value)) {
            return rtrim(rtrim(number_format($value, self::SCALE, '.', ''), '0'), '.') ?: '0';
        }

        return (string) $value;
    }

    public static function add(int|float|string|null $a, int|float|string|null $b): string
    {
        return self::bc() ? bcadd(self::of($a), self::of($b), self::SCALE) : self::fl((float) $a + (float) $b);
    }

    public static function sub(int|float|string|null $a, int|float|string|null $b): string
    {
        return self::bc() ? bcsub(self::of($a), self::of($b), self::SCALE) : self::fl((float) $a - (float) $b);
    }

    public static function mul(int|float|string|null $a, int|float|string|null $b): string
    {
        return self::bc() ? bcmul(self::of($a), self::of($b), self::SCALE) : self::fl((float) $a * (float) $b);
    }

    public static function div(int|float|string|null $a, int|float|string|null $b): string
    {
        if (self::cmp($b, 0) === 0) {
            return '0';
        }

        return self::bc() ? bcdiv(self::of($a), self::of($b), self::SCALE) : self::fl((float) $a / (float) $b);
    }

    public static function cmp(int|float|string|null $a, int|float|string|null $b): int
    {
        return self::bc() ? bccomp(self::of($a), self::of($b), self::SCALE) : (round((float) $a, self::SCALE) <=> round((float) $b, self::SCALE));
    }

    /**
     * Rounds half away from zero to $places decimals and returns a fixed-scale string ("1234.50").
     */
    public static function round(int|float|string|null $value, int $places = 2): string
    {
        if (! self::bc()) {
            return number_format(round((float) $value, $places), $places, '.', '');
        }

        $number = self::of($value);
        $half = '0.'.str_repeat('0', $places).'5';

        return bcadd($number, bccomp($number, '0', self::SCALE) < 0 ? '-'.$half : $half, $places);
    }

    public static function toFloat(int|float|string|null $value, int $places = 2): float
    {
        return (float) self::round($value, $places);
    }

    private static function bc(): bool
    {
        return function_exists('bcadd');
    }

    private static function fl(float $value): string
    {
        return self::of(round($value, self::SCALE));
    }
}
