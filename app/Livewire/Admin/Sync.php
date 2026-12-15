<?php

namespace App\Livewire\Admin;

use App\Enums\SyncJob;
use App\Jobs\RunSyncCommand;
use App\Services\MarketData\SyncStatusService;
use Livewire\Component;

/**
 * Admin sync-status page (ADM-3): the last run of every sync job and a "Run now" button.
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

    public function render(SyncStatusService $status)
    {
        return view('livewire.admin.sync', [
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
