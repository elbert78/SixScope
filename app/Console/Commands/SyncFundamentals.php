<?php

namespace App\Console\Commands;

use App\Enums\SyncJob;
use App\Enums\SyncStatus;
use App\Models\SyncRun;
use App\Services\MarketData\FundamentalsSyncService;
use App\Services\MarketData\SyncRunRecorder;
use App\Services\MarketData\TradingCalendar;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('fundamentals:sync {--ticker=* : Only sync these tickers} {--force : Resync stocks already synced today and run on a non-Trading Day}')]
class SyncFundamentals extends Command
{
    protected $description = 'Refresh Ratios, statements, ownership, upcoming event dates and sector/industry, then write today\'s Ratio Snapshot';

    public function handle(SyncRunRecorder $recorder, FundamentalsSyncService $fundamentals, TradingCalendar $calendar): int
    {
        if (! $this->option('force') && ! $calendar->isTradingDay($calendar->today())) {
            $recorder->skipped(SyncJob::Fundamentals, 'Not a Trading Day.');
            $this->info('Not a Trading Day; skipped.');

            return self::SUCCESS;
        }

        $tickers = array_map('strtoupper', $this->option('ticker'));
        $run = $recorder->run(
            SyncJob::Fundamentals,
            fn (SyncRun $run) => $fundamentals->sync($run, $tickers, (bool) $this->option('force')),
        );

        if ($run->status === SyncStatus::Failed) {
            $this->error("Fundamentals sync failed: {$run->error} Stored data was kept; rerun to resume.");

            return self::FAILURE;
        }

        $this->info("Fundamentals synced: {$run->rows_changed} stocks updated.");

        return self::SUCCESS;
    }
}
