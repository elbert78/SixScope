<?php

namespace App\Console\Commands;

use App\Enums\SyncJob;
use App\Enums\SyncStatus;
use App\Models\SyncRun;
use App\Services\MarketData\DailySyncService;
use App\Services\MarketData\SyncRunRecorder;
use App\Services\MarketData\TradingCalendar;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('prices:sync-daily {--ticker=* : Only sync these tickers (skips indices)} {--force : Run even when today is not a Trading Day}')]
class SyncDailyPrices extends Command
{
    protected $description = 'Store daily OHLCV bars, dividend and split events, backfill missing history and prune old Intraday Points';

    public function handle(SyncRunRecorder $recorder, DailySyncService $daily, TradingCalendar $calendar): int
    {
        if (! $this->option('force') && ! $calendar->isTradingDay($calendar->today())) {
            $recorder->skipped(SyncJob::DailyPrices, 'Not a Trading Day.');
            $this->info('Not a Trading Day; skipped.');

            return self::SUCCESS;
        }

        $tickers = array_map('strtoupper', $this->option('ticker'));
        $run = $recorder->run(SyncJob::DailyPrices, fn (SyncRun $run) => $daily->sync($run, $tickers));

        if ($run->status === SyncStatus::Failed) {
            $this->error("Daily sync failed: {$run->error} Stored data was kept; rerun to resume.");

            return self::FAILURE;
        }

        $this->info("Daily prices synced: {$run->rows_changed} bars stored.");

        return self::SUCCESS;
    }
}
