<?php

namespace App\Services\MarketData;

use App\Models\TradingDay;
use App\Services\StockData\StockDataUnavailableException;
use App\Services\StockData\TradingCalendarSource;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Answers which days IDX trades (DATA-9). A Trading Day is a weekday that is not an IDX holiday and
 * has not been recorded as non-trading. Holidays load on request, with no scheduler: the first question of a
 * request reloads them from the holiday source when the current year has none or the stored ones are older than
 * a week. A failed load keeps the stored holidays and is not retried for a while.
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

    private const LOADED_AT = 'trading-calendar:loaded-at';

    private const FAILED_AT = 'trading-calendar:failed-at';

    /** Seconds a failed holiday load is not retried. */
    private const FAILURE_SECONDS = 900;

    private bool $holidaysChecked = false;

    public function __construct(private readonly TradingCalendarSource $source) {}

    public function isTradingDay(CarbonInterface $date): bool
    {
        $this->ensureHolidays();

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

    /**
     * Reloads the IDX holidays when the current year has none stored or the last load is older than a week.
     * Existing rows are updated, never removed. Never throws.
     */
    public function ensureHolidays(): void
    {
        if ($this->holidaysChecked) {
            return;
        }

        $this->holidaysChecked = true;

        if (! config('stockdata.live_refresh')) {
            return;
        }

        $loadedAt = Cache::get(self::LOADED_AT);
        $year = now(self::TIMEZONE)->year;
        $maxAge = (int) config('stockdata.holidays_refresh_days', 7) * 86400;

        $current = $loadedAt !== null && now()->getTimestamp() - (int) $loadedAt < $maxAge
            && TradingDay::query()->whereBetween('date', ["{$year}-01-01", "{$year}-12-31"])->exists();

        if ($current || Cache::has(self::FAILED_AT)) {
            return;
        }

        try {
            $this->loadHolidays();
            Cache::forever(self::LOADED_AT, now()->getTimestamp());
        } catch (Throwable $e) {
            Log::warning('Trading calendar load failed: '.$e->getMessage());
            Cache::put(self::FAILED_AT, true, self::FAILURE_SECONDS);
        }
    }

    /**
     * @throws StockDataUnavailableException
     */
    private function loadHolidays(): void
    {
        foreach ($this->source->holidays() as $holiday) {
            TradingDay::updateOrCreate(
                ['date' => $holiday->date],
                ['is_trading_day' => false, 'reason' => $holiday->name],
            );
        }
    }
}
