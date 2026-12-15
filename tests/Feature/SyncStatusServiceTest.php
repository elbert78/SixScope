<?php

namespace Tests\Feature;

use App\Enums\SyncJob;
use App\Enums\SyncStatus;
use App\Models\SyncRun;
use App\Services\MarketData\SyncRunRecorder;
use App\Services\MarketData\SyncStatusService;
use App\Services\StockData\StockDataUnavailableException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class SyncStatusServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_data_12_last_runs_returns_the_latest_run_of_every_job(): void
    {
        SyncRun::factory()->create(['job' => SyncJob::Quotes, 'started_at' => now()->subHours(2), 'rows_changed' => 1]);
        $latest = SyncRun::factory()->failed()->create(['job' => SyncJob::Quotes, 'started_at' => now()->subHour()]);
        SyncRun::factory()->create(['job' => SyncJob::Universe, 'started_at' => now()->subDay()]);

        $runs = app(SyncStatusService::class)->lastRuns();

        $this->assertSame(array_map(fn (SyncJob $job) => $job->value, SyncJob::cases()), array_keys($runs));
        $this->assertTrue($runs['quotes:sync']->is($latest));
        $this->assertSame(SyncStatus::Failed, $runs['quotes:sync']->status);
        $this->assertNotNull($runs['universe:sync']);
        $this->assertNull($runs['calendar:sync']);
        $this->assertNull($runs['prices:sync-daily']);
    }

    public function test_data_12_the_recorder_writes_one_row_per_run_with_the_result(): void
    {
        $recorder = app(SyncRunRecorder::class);

        $ok = $recorder->run(SyncJob::Calendar, fn (SyncRun $run) => $run->increment('rows_changed', 4));
        $failed = $recorder->run(SyncJob::Calendar, fn () => throw new StockDataUnavailableException('boom'));
        $skipped = $recorder->skipped(SyncJob::Calendar, 'Not a Trading Day.');

        $this->assertSame(3, SyncRun::count());
        $this->assertSame([SyncStatus::Succeeded, 4, null], [$ok->status, $ok->rows_changed, $ok->error]);
        $this->assertSame([SyncStatus::Failed, 'boom'], [$failed->status, $failed->error]);
        $this->assertSame(SyncStatus::Skipped, $skipped->status);
        $this->assertNotNull($ok->finished_at);
    }

    public function test_data_12_an_unexpected_exception_is_recorded_and_rethrown(): void
    {
        try {
            app(SyncRunRecorder::class)->run(SyncJob::Quotes, fn () => throw new RuntimeException('bug'));
            $this->fail('Expected exception');
        } catch (RuntimeException) {
            $run = SyncRun::firstOrFail();
            $this->assertSame(SyncStatus::Failed, $run->status);
            $this->assertSame('bug', $run->error);
        }
    }
}
