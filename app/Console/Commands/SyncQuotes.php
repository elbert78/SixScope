<?php

namespace App\Console\Commands;

use App\Enums\SyncJob;
use App\Enums\SyncStatus;
use App\Models\SyncRun;
use App\Services\MarketData\QuoteSyncService;
use App\Services\MarketData\SyncRunRecorder;
use App\Services\MarketData\TradingCalendar;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('quotes:sync {--ticker=* : Only sync these tickers (skips indices)} {--force : Run even when today is not a Trading Day}')]
class SyncQuotes extends Command
{
    protected $description = 'Refresh the Quote of every active stock and both indices and store an Intraday Point for each';

    public function handle(SyncRunRecorder $recorder, QuoteSyncService $quotes, TradingCalendar $calendar): int
    {
        if (! $this->option('force') && ! $calendar->isTradingDay($calendar->today())) {
            $recorder->skipped(SyncJob::Quotes, 'Not a Trading Day.');
            $this->info('Not a Trading Day; skipped.');

            return self::SUCCESS;
        }

        $tickers = array_map('strtoupper', $this->option('ticker'));
        $run = $recorder->run(SyncJob::Quotes, fn (SyncRun $run) => $quotes->sync($run, $tickers));

        if ($run->status === SyncStatus::Failed) {
            $this->error("Quote sync failed: {$run->error} Previously stored data was kept.");

            return self::FAILURE;
        }

        $this->info("Quotes synced: {$run->rows_changed} updated.");

        return self::SUCCESS;
    }
}
