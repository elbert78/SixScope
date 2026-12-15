<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use IntlDateFormatter;
use NumberFormatter;

/**
 * The single place that turns numbers and dates into display strings (I18N-3).
 * Every method follows the current application locale unless one is passed.
 */
class Format
{
    public const NA = 'N/A';

    public const DISPLAY_TIMEZONE = 'Asia/Jakarta';

    /** @var array<string, string> */
    private const INTL_LOCALES = ['en' => 'en_US', 'id' => 'id_ID'];

    /**
     * Magnitude suffixes per locale. "M" is billion (miliar) in Indonesian and million in English.
     *
     * @var array<string, array{trillion: string, billion: string, million: string}>
     */
    private const SUFFIXES = [
        'en' => ['trillion' => 'T', 'billion' => 'B', 'million' => 'M'],
        'id' => ['trillion' => ' T', 'billion' => ' M', 'million' => ' jt'],
    ];

    /** @var array<string, NumberFormatter> */
    private static array $numberFormatters = [];

    /**
     * Normalised locale code (`en` or `id`).
     */
    public static function locale(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return array_key_exists($locale, self::INTL_LOCALES) ? $locale : 'en';
    }

    /**
     * Plain localised number with a fixed number of decimals (no unit, no sign handling).
     */
    public static function number(?float $value, int $decimals = 0, ?string $locale = null): string
    {
        if ($value === null) {
            return self::NA;
        }

        $locale = self::locale($locale);
        $key = $locale.':'.$decimals;

        if (! isset(self::$numberFormatters[$key])) {
            $formatter = new NumberFormatter(self::INTL_LOCALES[$locale], NumberFormatter::DECIMAL);
            $formatter->setAttribute(NumberFormatter::MIN_FRACTION_DIGITS, $decimals);
            $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, $decimals);
            $formatter->setAttribute(NumberFormatter::ROUNDING_MODE, NumberFormatter::ROUND_HALFUP);
            self::$numberFormatters[$key] = $formatter;
        }

        return self::$numberFormatters[$key]->format($value);
    }

    public static function rupiah(?float $value, ?string $locale = null): string
    {
        return $value === null ? self::NA : 'Rp '.self::number($value, 0, $locale);
    }

    /**
     * Large amounts in T / B / M (en) or T / M / jt (id); smaller amounts in full rupiah.
     */
    public static function marketCap(?float $value, ?string $locale = null): string
    {
        if ($value === null) {
            return self::NA;
        }

        $suffixes = self::SUFFIXES[self::locale($locale)];

        return match (true) {
            abs($value) >= 1e12 => 'Rp '.self::number($value / 1e12, 1, $locale).$suffixes['trillion'],
            abs($value) >= 1e9 => 'Rp '.self::number($value / 1e9, 1, $locale).$suffixes['billion'],
            abs($value) >= 1e6 => 'Rp '.self::number($value / 1e6, 1, $locale).$suffixes['million'],
            default => self::rupiah($value, $locale),
        };
    }

    /**
     * Large plain numbers (shares, counts) in T / B / M (en) or T / M / jt (id), without a currency.
     */
    public static function compact(?float $value, ?string $locale = null): string
    {
        if ($value === null) {
            return self::NA;
        }

        $suffixes = self::SUFFIXES[self::locale($locale)];

        return match (true) {
            abs($value) >= 1e12 => self::number($value / 1e12, 1, $locale).$suffixes['trillion'],
            abs($value) >= 1e9 => self::number($value / 1e9, 1, $locale).$suffixes['billion'],
            abs($value) >= 1e6 => self::number($value / 1e6, 1, $locale).$suffixes['million'],
            default => self::number($value, 0, $locale),
        };
    }

    public static function percent(?float $value, bool $signed = false, ?string $locale = null): string
    {
        if ($value === null) {
            return self::NA;
        }

        $sign = $signed && round($value, 2) > 0 ? '+' : '';

        return $sign.self::number($value, 2, $locale).'%';
    }

    /**
     * Plain number with two decimals, e.g. index levels.
     */
    public static function ratio(?float $value, ?string $locale = null): string
    {
        return self::number($value, 2, $locale);
    }

    /**
     * A valuation multiple such as P/E: `12.22×` / `12,22×`.
     */
    public static function multiple(?float $value, ?string $locale = null): string
    {
        return $value === null ? self::NA : self::number($value, 2, $locale).'×';
    }

    public static function signedRupiah(?float $value, ?string $locale = null): string
    {
        if ($value === null) {
            return self::NA;
        }

        $rounded = round($value);

        return match (true) {
            $rounded > 0 => '+Rp '.self::number($rounded, 0, $locale),
            $rounded < 0 => '-Rp '.self::number(abs($rounded), 0, $locale),
            default => 'Rp 0',
        };
    }

    /**
     * Calendar date, e.g. `15 Dec 2026` / `15 Des 2026`.
     */
    public static function date(CarbonInterface|string|null $value, ?string $locale = null): string
    {
        if ($value === null || $value === '') {
            return self::NA;
        }

        $date = $value instanceof CarbonInterface ? $value : Carbon::parse($value);

        $formatter = new IntlDateFormatter(
            self::INTL_LOCALES[self::locale($locale)],
            IntlDateFormatter::NONE,
            IntlDateFormatter::NONE,
            $date->getTimezone()->getName(),
            IntlDateFormatter::GREGORIAN,
            'd MMM y',
        );

        return (string) $formatter->format($date);
    }

    /**
     * Time of day in Jakarta time, e.g. `14:15 WIB`.
     */
    public static function time(CarbonInterface|string|null $value): string
    {
        if ($value === null || $value === '') {
            return self::NA;
        }

        $moment = $value instanceof CarbonInterface ? $value : Carbon::parse($value);

        return $moment->copy()->setTimezone(self::DISPLAY_TIMEZONE)->format('H:i').' WIB';
    }

    /**
     * The As Of label of a Quote or chart point (DATA-11): `14:15 WIB` today, `15 Dec 2026 14:15 WIB` on another day.
     */
    public static function asOf(CarbonInterface|string|null $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $moment = ($value instanceof CarbonInterface ? $value : Carbon::parse($value))->copy()->setTimezone(self::DISPLAY_TIMEZONE);

        return $moment->isToday() ? self::time($moment) : self::date($moment).' '.self::time($moment);
    }

    public static function changeClass(?float $value): string
    {
        return match (true) {
            $value === null, round($value, 2) == 0.0 => 'text-muted',
            $value > 0 => 'text-positive',
            default => 'text-negative',
        };
    }
}
