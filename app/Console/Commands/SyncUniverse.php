<?php

namespace App\Console\Commands;

use App\Enums\SyncJob;
use App\Enums\SyncStatus;
use App\Models\SyncRun;
use App\Services\MarketData\SyncRunRecorder;
use App\Services\MarketData\UniverseSyncService;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('universe:sync')]
class SyncUniverse extends Command
{
    protected $description = 'Sync the Universe from the fzn0x/idx universe list and the LQ45 flags from config';

    public function handle(SyncRunRecorder $recorder, UniverseSyncService $universe): int
    {
        $run = $recorder->run(SyncJob::Universe, fn (SyncRun $run) => $universe->sync($run));

        if ($run->status === SyncStatus::Failed) {
            $this->error("Universe sync failed: {$run->error} Previously stored data was kept.");

            return self::FAILURE;
        }

        $this->info("Universe synced: {$run->rows_changed} stocks changed.");

        return self::SUCCESS;
    }
}
