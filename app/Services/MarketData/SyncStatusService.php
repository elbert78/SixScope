<?php

namespace App\Services\MarketData;

use App\Enums\SyncJob;
use App\Models\SyncRun;

/**
 * Read side of the Admin sync-status page (ADM-3).
 */
class SyncStatusService
{
    /**
     * The latest run of every sync job (null when a job never ran), keyed by job name.
     *
     * @return array<string, SyncRun|null>
     */
    public function lastRuns(): array
    {
        $runs = [];

        foreach (SyncJob::cases() as $job) {
            $runs[$job->value] = $this->lastRun($job);
        }

        return $runs;
    }

    public function lastRun(SyncJob $job): ?SyncRun
    {
        return SyncRun::query()->where('job', $job->value)->latest('started_at')->latest('id')->first();
    }
}
