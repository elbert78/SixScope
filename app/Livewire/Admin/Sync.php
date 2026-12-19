<?php

namespace App\Livewire\Admin;

use App\Enums\SyncJob;
use App\Jobs\RunSyncCommand;
use App\Services\MarketData\MarketSnapshotService;
use App\Services\MarketData\SyncStatusService;
use App\Services\StockData\Yahoo\YahooClient;
use Livewire\Component;

/**
 * Admin sync-status page (ADM-3): the last run of every sync job and a "Run now" button, plus the TradingView and Yahoo on-request data status.
 */
class Sync extends Component
{
    public ?string $message = null;

    public function runNow(string $job): void
    {
        $syncJob = SyncJob::tryFrom($job);

        if ($syncJob === null) {
            return;
        }

        RunSyncCommand::dispatch($syncJob);

        $this->message = __('admin.sync_queued', ['job' => __("admin.sync_jobs.{$syncJob->value}")]);
    }

    public function refreshMarketData(MarketSnapshotService $snapshot): void
    {
        $snapshot->ensureFresh(force: true);

        $this->message = $snapshot->status()['error'] === null
            ? __('admin.market_refreshed_message')
            : __('admin.market_refresh_failed_message');
    }

    public function render(SyncStatusService $status, MarketSnapshotService $snapshot, YahooClient $yahoo)
    {
        return view('livewire.admin.sync', [
            'market' => $snapshot->status(),
            'yahoo' => $yahoo->status(),
            'rows' => collect(SyncJob::cases())->map(fn (SyncJob $job): array => [
                'job' => $job,
                'run' => $status->lastRun($job),
            ]),
        ])->layout('components.layouts.app', [
            'title' => __('admin.sync_title'),
            'breadcrumbs' => [__('nav.items.admin'), __('admin.sync_title')],
        ]);
    }
}
