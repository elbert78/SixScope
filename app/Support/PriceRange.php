<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Chart time ranges, anchored on the latest stored price date (not "today"),
 * so a range always ends at the most recent data point.
 */
class PriceRange
{
    public const DEFAULT = '1Y';

    /** Months covered by each range. */
    public const RANGES = ['1M' => 1, '3M' => 3, '6M' => 6, '1Y' => 12, '5Y' => 60];

    /**
     * A range is available when the oldest stored price is no more than this many
     * days after the range start (covers weekends, holidays and a sync that began slightly late).
     */
    public const TOLERANCE_DAYS = 10;

    public static function isValid(?string $range): bool
    {
        return $range !== null && array_key_exists($range, self::RANGES);
    }

    public static function start(string $range, CarbonInterface $latest): CarbonInterface
    {
        return $latest->copy()->subMonthsNoOverflow(self::RANGES[$range]);
    }

    public static function isAvailable(string $range, CarbonInterface $oldest, CarbonInterface $latest): bool
    {
        return $oldest->lte(self::start($range, $latest)->addDays(self::TOLERANCE_DAYS));
    }

    /**
     * @return array<string, bool> range => available
     */
    public static function availability(?CarbonInterface $oldest, ?CarbonInterface $latest): array
    {
        $result = [];

        foreach (array_keys(self::RANGES) as $range) {
            $result[$range] = $oldest !== null && $latest !== null && self::isAvailable($range, $oldest, $latest);
        }

        return $result;
    }

    /**
     * The range actually shown: the requested one if available, else the longest available one, else null (show all data).
     *
     * @param  array<string, bool>  $availability
     */
    public static function resolve(string $requested, array $availability): ?string
    {
        if ($availability[$requested] ?? false) {
            return $requested;
        }

        $available = array_keys(array_filter($availability));

        return $available === [] ? null : end($available);
    }
}
