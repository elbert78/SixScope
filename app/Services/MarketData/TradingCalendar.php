<?php

namespace App\Services\MarketData;

use App\Models\TradingDay;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Answers which days IDX trades (DATA-9). A Trading Day is a weekday that is not an IDX holiday and
 * has not been recorded as non-trading (a weekday with no Yahoo bar after the daily sync).
 */
class TradingCalendar
{
    public const TIMEZONE = 'Asia/Jakarta';

    /**
     * Session start (inclusive) and end (exclusive) per weekday, in minutes after midnight WIB.
     * Monday to Thursday: 09:00-12:00 and 13:30-15:50. Friday: 09:00-11:30 and 14:00-15:50.
     */
    private const SESSIONS = [
        'default' => [[540, 720], [810, 950]],
        'friday' => [[540, 690], [840, 950]],
    ];

    public function isTradingDay(CarbonInterface $date): bool
    {
        $day = CarbonImmutable::parse($date->format('Y-m-d'));

        if ($day->isWeekend()) {
            return false;
        }

        $row = TradingDay::query()->whereDate('date', $day->toDateString())->first();

        return $row === null || $row->is_trading_day;
    }

    public function isSessionOpen(CarbonInterface $at): bool
    {
        $local = CarbonImmutable::instance($at)->setTimezone(self::TIMEZONE);

        if (! $this->isTradingDay($local)) {
            return false;
        }

        $minutes = $local->hour * 60 + $local->minute;

        foreach (self::SESSIONS[$local->isFriday() ? 'friday' : 'default'] as [$start, $end]) {
            if ($minutes >= $start && $minutes < $end) {
                return true;
            }
        }

        return false;
    }

    /**
     * The closest Trading Day strictly before $date, as a date at midnight.
     */
    public function previousTradingDay(CarbonInterface $date): CarbonImmutable
    {
        $day = CarbonImmutable::parse($date->format('Y-m-d'));

        for ($i = 0; $i < 60; $i++) {
            $day = $day->subDay();

            if ($this->isTradingDay($day)) {
                return $day;
            }
        }

        return $day;
    }

    /**
     * The most recent $count Trading Days up to and including $date (newest first).
     *
     * @return list<CarbonImmutable>
     */
    public function lastTradingDays(CarbonInterface $date, int $count): array
    {
        $day = CarbonImmutable::parse($date->format('Y-m-d'));
        $days = [];

        for ($i = 0; $i < 90 && count($days) < $count; $i++, $day = $day->subDay()) {
            if ($this->isTradingDay($day)) {
                $days[] = $day;
            }
        }

        return $days;
    }

    /**
     * Today's date in Asia/Jakarta, as a date at midnight.
     */
    public function today(): CarbonImmutable
    {
        return CarbonImmutable::parse(now(self::TIMEZONE)->format('Y-m-d'));
    }
}
