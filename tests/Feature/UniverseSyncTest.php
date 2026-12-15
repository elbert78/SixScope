<?php

namespace Tests\Feature;

use App\Enums\SyncJob;
use App\Enums\SyncStatus;
use App\Models\Stock;
use App\Models\StockPrice;
use App\Models\SyncRun;
use App\Models\User;
use App\Services\MarketData\UniverseSyncService;
use App\Services\StockData\StockDataUnavailableException;
use App\Services\StockData\UnknownTickerException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakesMarketData;
use Tests\TestCase;

class UniverseSyncTest extends TestCase
{
    use FakesMarketData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpMarketData();
        $this->fakeGithub();
    }

    public function test_data_1_universe_sync_adds_every_issuer_in_the_source(): void
    {
        $this->artisan('universe:sync')->assertSuccessful();

        $this->assertSame(['AADI', 'BBCA', 'BBRI', 'TLKM', 'ZZZZ'], Stock::orderBy('ticker')->pluck('ticker')->all());
        $this->assertTrue(Stock::where('ticker', 'ZZZZ')->first()->is_active);
        $this->assertSame('NEW LISTING Tbk', Stock::where('ticker', 'ZZZZ')->first()->name);
        // LQ45 members take the hand-edited name and sector from config.
        $this->assertSame('Bank Central Asia Tbk', Stock::where('ticker', 'BBCA')->first()->name);
        $this->assertSame('Financial Services', Stock::where('ticker', 'BBCA')->first()->sector);

        $run = SyncRun::firstOrFail();
        $this->assertSame(SyncJob::Universe, $run->job);
        $this->assertSame(SyncStatus::Succeeded, $run->status);
        $this->assertSame(5, $run->rows_changed);
    }

    public function test_data_1_comment_lines_and_the_header_are_not_issuers(): void
    {
        $this->artisan('universe:sync')->assertSuccessful();

        $this->assertSame(0, Stock::where('ticker', 'like', '#%')->orWhere('ticker', 'SYMBOL')->count());
    }

    public function test_data_2_a_second_sync_changes_nothing_and_keeps_existing_data(): void
    {
        Stock::factory()->create(['ticker' => 'BBRI', 'name' => 'Bank Rakyat Indonesia (Persero) Tbk', 'sector' => 'Financial Services', 'price' => 4000]);

        $this->artisan('universe:sync')->assertSuccessful();
        $this->artisan('universe:sync')->assertSuccessful();

        $this->assertSame(5, Stock::count());
        $this->assertSame('Bank Rakyat Indonesia (Persero) Tbk', Stock::where('ticker', 'BBRI')->first()->name);
        $this->assertEquals(4000, Stock::where('ticker', 'BBRI')->first()->price);
        $this->assertSame(0, SyncRun::latest('id')->first()->rows_changed);
    }

    public function test_data_2_a_ticker_missing_from_the_source_becomes_inactive_and_keeps_its_history(): void
    {
        $gone = Stock::factory()->create(['ticker' => 'GONE']);
        StockPrice::factory()->create(['stock_id' => $gone->id, 'date' => '2026-12-10']);

        $this->artisan('universe:sync')->assertSuccessful();

        $gone->refresh();
        $this->assertFalse($gone->is_active);
        $this->assertSame(1, $gone->prices()->count());
        $this->assertTrue(Stock::where('ticker', 'BBCA')->first()->is_active);
        $this->assertNotContains('GONE', Stock::active()->pluck('ticker')->all());
    }

    public function test_data_2_an_inactive_stock_that_returns_to_the_source_is_reactivated(): void
    {
        Stock::factory()->inactive()->create(['ticker' => 'TLKM']);

        $this->artisan('universe:sync')->assertSuccessful();

        $this->assertTrue(Stock::where('ticker', 'TLKM')->first()->is_active);
    }

    public function test_data_3_an_admin_added_ticker_is_never_marked_inactive_by_the_sync(): void
    {
        $admin = User::factory()->create();
        $mine = Stock::factory()->addedBy($admin)->create(['ticker' => 'ADMN']);
        $other = Stock::factory()->create(['ticker' => 'OTHR']);

        $this->artisan('universe:sync')->assertSuccessful();

        $this->assertTrue($mine->fresh()->is_active);
        $this->assertFalse($other->fresh()->is_active);
    }

    public function test_data_2_the_sync_never_deletes_a_stock(): void
    {
        Stock::factory()->count(3)->create();

        $this->artisan('universe:sync')->assertSuccessful();

        $this->assertSame(8, Stock::count());
    }

    public function test_data_4_lq45_membership_comes_from_config(): void
    {
        $stale = Stock::factory()->lq45()->create(['ticker' => 'TLKM']);

        $this->artisan('universe:sync')->assertSuccessful();

        $this->assertTrue(Stock::where('ticker', 'BBCA')->first()->is_lq45);
        $this->assertFalse($stale->fresh()->is_lq45);
        $this->assertFalse(Stock::where('ticker', 'ZZZZ')->first()->is_lq45);
    }

    public function test_data_2_a_failed_download_keeps_the_universe_and_records_the_failure(): void
    {
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake(['raw.githubusercontent.com/*' => Http::response('', 503)]);
        Stock::factory()->create(['ticker' => 'BBCA']);

        $this->artisan('universe:sync')->assertFailed();

        $this->assertTrue(Stock::where('ticker', 'BBCA')->first()->is_active);
        $this->assertSame([60.0, 300.0, 900.0], $this->sleeper->sleeps);
        $run = SyncRun::firstOrFail();
        $this->assertSame(SyncStatus::Failed, $run->status);
        $this->assertStringContainsString('503', $run->error);
    }

    public function test_data_2_a_suspiciously_short_source_marks_nothing_inactive(): void
    {
        config(['universe.minimum_rows' => 100]);
        $stock = Stock::factory()->create(['ticker' => 'KEEP']);

        $this->artisan('universe:sync')->assertFailed();

        $this->assertTrue($stock->fresh()->is_active);
        $this->assertSame(SyncStatus::Failed, SyncRun::first()->status);
    }

    public function test_data_3_add_ticker_validates_against_yahoo_and_records_the_admin(): void
    {
        $this->fakeYahoo();
        $admin = User::factory()->create();

        $stock = app(UniverseSyncService::class)->addTicker('bbri.jk', $admin);

        $this->assertSame('BBRI', $stock->ticker);
        $this->assertSame($admin->id, $stock->added_by);
        $this->assertTrue($stock->is_active);
        $this->assertSame('Bank Rakyat Indonesia (Persero) Tbk', $stock->name);
        $this->assertEquals(4120, $stock->fresh()->price);
        $this->assertNotNull($stock->quote);
        $this->assertSame(1, $this->requestCount('symbols=BBRI.JK'));
    }

    public function test_data_3_add_ticker_rejects_codes_yahoo_does_not_know(): void
    {
        $this->fakeYahoo();

        $this->expectException(UnknownTickerException::class);

        try {
            app(UniverseSyncService::class)->addTicker('NOPE', User::factory()->create());
        } finally {
            $this->assertSame(0, Stock::count());
        }
    }

    public function test_data_3_add_ticker_rejects_malformed_codes_without_calling_yahoo(): void
    {
        $this->fakeYahoo();

        try {
            app(UniverseSyncService::class)->addTicker('BB CA;', User::factory()->create());
            $this->fail('Expected UnknownTickerException');
        } catch (UnknownTickerException) {
            Http::assertNothingSent();
        }
    }

    public function test_data_3_add_ticker_surfaces_a_yahoo_outage_instead_of_calling_the_code_unknown(): void
    {
        $this->fakeYahooFailing(429);

        $this->expectException(StockDataUnavailableException::class);

        app(UniverseSyncService::class)->addTicker('BBCA', User::factory()->create());
    }

    public function test_data_3_adding_an_inactive_ticker_reactivates_it_and_adding_twice_is_safe(): void
    {
        $this->fakeYahoo();
        $admin = User::factory()->create();
        Stock::factory()->inactive()->create(['ticker' => 'TLKM', 'name' => 'Keep This Name']);

        $service = app(UniverseSyncService::class);
        $service->addTicker('TLKM', $admin);
        $service->addTicker('TLKM', $admin);

        $stock = Stock::where('ticker', 'TLKM')->firstOrFail();
        $this->assertTrue($stock->is_active);
        $this->assertSame($admin->id, $stock->added_by);
        $this->assertSame('Keep This Name', $stock->name);
        $this->assertSame(1, Stock::count());
    }
}
