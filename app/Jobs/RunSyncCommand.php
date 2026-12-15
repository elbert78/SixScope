<?php

namespace App\Jobs;

use App\Enums\SyncJob;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Artisan;

/**
 * Runs one sync command in the queue worker for the Admin "Run now" button (ADM-3).
 * The command records its own sync_runs row, so the sync-status page shows the result.
 */
class RunSyncCommand implements ShouldQueue
{
    use Queueable;

    public function __construct(public SyncJob $syncJob) {}

    public function handle(): void
    {
        $command = Artisan::all()[$this->syncJob->value] ?? null;

        if ($command === null) {
            return;
        }

        // `--force` lets a manual run proceed on a non-Trading Day or resync today's rows, where the command supports it.
        $options = $command->getDefinition()->hasOption('force') ? ['--force' => true] : [];

        Artisan::call($this->syncJob->value, $options);
    }
}
