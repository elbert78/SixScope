<?php

namespace Tests\Feature;

use App\Enums\SyncJob;
use App\Enums\SyncStatus;
use App\Jobs\RunSyncCommand;
use App\Livewire\Admin\Sync;
use App\Models\Stock;
use App\Models\StockQuote;
use App\Models\SyncRun;
use App\Models\User;
use App\Services\MarketData\PriceHistoryService;
use App\Services\StockData\TradingView\TradingViewScanner;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\Support\FakesMarketData;
use Tests\TestCase;

class AdminSyncTest extends TestCase
{
    use FakesMarketData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpMarketData();
    }

    /** ADM-3 */
    public function test_adm_3_members_and_guests_cannot_open_the_page(): void
    {
        $this->get(route('admin.sync'))->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get(route('admin.sync'))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.sync'))->assertOk();
    }

    /** ADM-3 */
    public function test_adm_3_has_one_row_per_sync_job_with_a_label(): void
    {
        $component = Livewire::actingAs(User::factory()->admin()->create())->test(Sync::class);

        $component->assertViewHas('rows', fn ($rows) => $rows->count() === count(SyncJob::cases()));

        foreach (SyncJob::cases() as $job) {
            $component->assertSeeHtml('data-sync-job="'.$job->value.'"')->assertSee(__('admin.sync_jobs.'.$job->value));
            $this->assertNotSame('admin.sync_jobs.'.$job->value, __('admin.sync_jobs.'.$job->value), "Missing label for {$job->value}");
        }
    }

    /** ADM-3 */
    public function test_adm_3_every_job_label_exists_in_both_languages_including_news(): void
    {
        foreach (['en', 'id'] as $locale) {
            foreach ([...array_map(fn (SyncJob $job) => $job->value, SyncJob::cases()), 'news:sync'] as $value) {
                $this->assertTrue(trans()->has("admin.sync_jobs.{$value}", $locale, false), "{$locale} label for {$value}");
            }
        }
    }

    /** ADM-3 */
    public function test_adm_3_shows_the_last_run_start_end_result_rows_and_error(): void
    {
        SyncRun::factory()->create([
            'job' => SyncJob::News, 'status' => SyncStatus::Succeeded, 'rows_changed' => 955,
            'started_at' => CarbonImmutable::parse('2026-12-15 16:00', 'Asia/Jakarta')->utc(),
            'finished_at' => CarbonImmutable::parse('2026-12-15 16:02', 'Asia/Jakarta')->utc(),
        ]);
        SyncRun::factory()->create([
            'job' => SyncJob::News, 'status' => SyncStatus::Failed, 'rows_changed' => 3, 'error' => 'Yahoo Finance responded with HTTP 429.',
            'started_at' => CarbonImmutable::parse('2026-12-15 16:30', 'Asia/Jakarta')->utc(),
            'finished_at' => CarbonImmutable::parse('2026-12-15 16:31', 'Asia/Jakarta')->utc(),
        ]);

        Livewire::actingAs(User::factory()->admin()->create())->test(Sync::class)
            ->assertSee('16:30 WIB')
            ->assertSee('16:31 WIB')
            ->assertSee('Failed')
            ->assertSee('Yahoo Finance responded with HTTP 429.')
            ->assertDontSee('955')
            ->assertSee('Never run');
    }

    /** ADM-3 */
    public function test_adm_3_a_long_error_is_truncated_with_the_full_text_expandable(): void
    {
        $error = str_repeat('long error text ', 30);
        SyncRun::factory()->failed($error)->create(['job' => SyncJob::News]);

        $html = Livewire::actingAs(User::factory()->admin()->create())->test(Sync::class)->html();

        $this->assertStringContainsString('<details>', $html);
        $this->assertStringContainsString(trim($error), preg_replace('/\s+/', ' ', strip_tags($html)));
        $this->assertStringContainsString('...', $html);
    }

    /** ADM-3 */
    public function test_adm_3_run_now_queues_the_job_and_flashes_a_message(): void
    {
        Queue::fake();

        Livewire::actingAs(User::factory()->admin()->create())->test(Sync::class)
            ->call('runNow', 'news:sync')
            ->assertSee('News sync was queued.');

        Queue::assertPushed(RunSyncCommand::class, fn (RunSyncCommand $job) => $job->syncJob === SyncJob::News);
    }

    /** ADM-3 */
    public function test_adm_3_run_now_ignores_unknown_jobs(): void
    {
        Queue::fake();

        Livewire::actingAs(User::factory()->admin()->create())->test(Sync::class)->call('runNow', 'rm -rf');

        Queue::assertNothingPushed();
    }

    /** ADM-3 */
    public function test_adm_3_the_queued_job_runs_commands_that_have_no_force_option(): void
    {
        Http::fake(['*' => Http::response('', 500)]);

        (new RunSyncCommand(SyncJob::News))->handle();

        $this->assertSame(1, SyncRun::where('job', SyncJob::News->value)->count());
    }

    public function test_the_market_data_row_shows_the_last_refresh_and_refresh_now_forces_one(): void
    {
        Http::fake(['scanner.tradingview.com/*' => Http::response(['totalCount' => 1, 'data' => [
            ['s' => 'IDX:BBCA', 'd' => array_replace(array_fill(0, count(TradingViewScanner::COLUMNS), null), [0 => 'Bank Central Asia', 1 => 9000.0, 2 => 50.0])],
        ]])]);

        Livewire::actingAs(User::factory()->admin()->create())->test(Sync::class)
            ->assertSee('Market data (TradingView)')
            ->assertSeeHtml('data-market-refreshed')
            ->call('refreshMarketData')
            ->assertSee('Market data refreshed.')
            ->assertSeeHtml('data-market-rows');

        $this->assertSame(1, StockQuote::count());
    }

    public function test_the_market_data_row_shows_the_last_error_when_the_scanner_fails(): void
    {
        Http::fake(['scanner.tradingview.com/*' => Http::response('nope', 503)]);

        Livewire::actingAs(User::factory()->admin()->create())->test(Sync::class)
            ->call('refreshMarketData')
            ->assertSee('Market data could not be refreshed.')
            ->assertSeeHtml('data-market-error')
            ->assertSee('HTTP 503');
    }

    public function test_the_yahoo_status_shows_the_last_success_and_the_last_error(): void
    {
        config(['stockdata.live_refresh' => true]);
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)->test(Sync::class)
            ->assertSee('Charts and fundamentals (Yahoo Finance)')
            ->assertSeeHtml('data-yahoo-success')
            ->assertDontSeeHtml('data-yahoo-error');

        $this->fakeYahooFailing(429);
        app(PriceHistoryService::class)->ensureDaily(Stock::factory()->create(['ticker' => 'BBCA']));

        Livewire::actingAs($admin)->test(Sync::class)
            ->assertSeeHtml('data-yahoo-error')
            ->assertSee('HTTP 429');

        $this->travelTo(now()->addMinutes(2));
        $this->replaceHttpFake([]);
        $this->fakeYahoo();
        app(PriceHistoryService::class)->ensureDaily(Stock::factory()->create(['ticker' => 'TLKM']));

        Livewire::actingAs($admin)->test(Sync::class)->assertSee('16:47 WIB');
    }
}
