<?php

namespace App\Services\MarketData;

use App\Enums\SyncJob;
use App\Enums\SyncStatus;
use App\Models\SyncRun;
use App\Services\StockData\StockDataUnavailableException;
use Closure;
use Throwable;

/**
 * Writes one sync_runs row per job run (DATA-12). A provider failure keeps the data already stored
 * and ends the run as failed with the error text; any other exception is recorded and rethrown.
 */
class SyncRunRecorder
{
    /**
     * @param  Closure(SyncRun): void  $work  increments $run->rows_changed as it writes
     */
    public function run(SyncJob $job, Closure $work): SyncRun
    {
        $run = SyncRun::create(['job' => $job, 'started_at' => now(), 'status' => SyncStatus::Running]);

        try {
            $work($run);

            return $this->finish($run, SyncStatus::Succeeded);
        } catch (StockDataUnavailableException $e) {
            return $this->finish($run, SyncStatus::Failed, $e->getMessage());
        } catch (Throwable $e) {
            $this->finish($run, SyncStatus::Failed, $e->getMessage());

            throw $e;
        }
    }

    public function skipped(SyncJob $job, string $reason): SyncRun
    {
        return SyncRun::create([
            'job' => $job,
            'started_at' => now(),
            'finished_at' => now(),
            'status' => SyncStatus::Skipped,
            'error' => $reason,
        ]);
    }

    /**
     * A job may leave a note in $run->error while still succeeding (the News sync lists feeds that failed).
     */
    private function finish(SyncRun $run, SyncStatus $status, ?string $error = null): SyncRun
    {
        $run->forceFill(['status' => $status, 'finished_at' => now(), 'error' => $error ?? $run->error])->save();

        return $run;
    }
}
