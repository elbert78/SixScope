<?php

namespace App\Support;

class Format
{
    public const NA = 'N/A';

    public static function rupiah(?float $value): string
    {
        return $value === null ? self::NA : 'Rp '.number_format($value, 0, '.', ',');
    }

    public static function marketCap(?float $value): string
    {
        if ($value === null) {
            return self::NA;
        }

        if ($value >= 1e12) {
            return 'Rp '.number_format($value / 1e12, 1, '.', ',').'T';
        }

        if ($value >= 1e9) {
            return 'Rp '.number_format($value / 1e9, 1, '.', ',').'B';
        }

        return self::rupiah($value);
    }

    public static function percent(?float $value, bool $signed = false): string
    {
        if ($value === null) {
            return self::NA;
        }

        $sign = $signed && round($value, 2) > 0 ? '+' : '';

        return $sign.number_format($value, 2, '.', ',').'%';
    }

    public static function ratio(?float $value): string
    {
        return $value === null ? self::NA : number_format($value, 2, '.', ',');
    }

    public static function signedRupiah(?float $value): string
    {
        if ($value === null) {
            return self::NA;
        }

        $rounded = round($value);

        return match (true) {
            $rounded > 0 => '+Rp '.number_format($rounded, 0, '.', ','),
            $rounded < 0 => '-Rp '.number_format(abs($rounded), 0, '.', ','),
            default => 'Rp 0',
        };
    }

    public static function changeClass(?float $value): string
    {
        return match (true) {
            $value === null, round($value, 2) == 0.0 => 'text-gray-400',
            $value > 0 => 'text-positive',
            default => 'text-negative',
        };
    }
}
