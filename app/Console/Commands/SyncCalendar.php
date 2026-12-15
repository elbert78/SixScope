<?php

namespace App\Console\Commands;

use App\Enums\SyncJob;
use App\Enums\SyncStatus;
use App\Models\SyncRun;
use App\Services\MarketData\CalendarSyncService;
use App\Services\MarketData\SyncRunRecorder;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('calendar:sync')]
class SyncCalendar extends Command
{
    protected $description = 'Load IDX trading holidays from the fzn0x/idx holidays list';

    public function handle(SyncRunRecorder $recorder, CalendarSyncService $calendar): int
    {
        $run = $recorder->run(SyncJob::Calendar, fn (SyncRun $run) => $calendar->sync($run));

        if ($run->status === SyncStatus::Failed) {
            $this->error("Calendar sync failed: {$run->error} Previously stored data was kept.");

            return self::FAILURE;
        }

        $this->info("Calendar synced: {$run->rows_changed} days changed.");

        return self::SUCCESS;
    }
}
