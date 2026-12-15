<?php

namespace App\Services\MarketData;

use App\Models\SyncRun;
use App\Models\TradingDay;
use App\Services\StockData\TradingCalendarSource;

/**
 * Loads IDX holidays into trading_days (DATA-9). Existing rows are updated, never removed.
 */
class CalendarSyncService
{
    public function __construct(private readonly TradingCalendarSource $source) {}

    public function sync(SyncRun $run): void
    {
        foreach ($this->source->holidays() as $holiday) {
            $day = TradingDay::updateOrCreate(
                ['date' => $holiday->date],
                ['is_trading_day' => false, 'reason' => $holiday->name],
            );

            if ($day->wasRecentlyCreated || $day->wasChanged()) {
                $run->increment('rows_changed');
            }
        }
    }
}
