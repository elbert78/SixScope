<?php

namespace App\Console\Commands;

use App\Enums\SyncJob;
use App\Enums\SyncStatus;
use App\Models\SyncRun;
use App\Services\MarketData\SyncRunRecorder;
use App\Services\News\NewsSyncService;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('news:sync')]
class SyncNews extends Command
{
    protected $description = 'Poll the news RSS feeds, store new News Items with their tags and delete items older than 90 days';

    public function handle(SyncRunRecorder $recorder, NewsSyncService $news): int
    {
        $run = $recorder->run(SyncJob::News, fn (SyncRun $run) => $news->sync($run));

        if ($run->status === SyncStatus::Failed) {
            $this->error("News sync failed: {$run->error}");

            return self::FAILURE;
        }

        if ($run->error !== null) {
            $this->warn("Some feeds failed: {$run->error}");
        }

        $this->info("News synced: {$run->rows_changed} new items.");

        return self::SUCCESS;
    }
}
