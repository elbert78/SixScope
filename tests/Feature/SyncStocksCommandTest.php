<?php

namespace Tests\Feature;

use App\Models\MarketIndex;
use App\Models\Stock;
use App\Models\StockPrice;
use App\Services\StockData\IndexSnapshot;
use App\Services\StockData\StockDataProvider;
use App\Services\StockData\StockDataUnavailableException;
use App\Services\StockData\StockSnapshot;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SyncStocksCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_sync_populates_universe_history_and_indices(): void
    {
        $this->artisan('stocks:sync')->assertSuccessful();

        $this->assertSame(45, Stock::count());
        $this->assertSame(2, MarketIndex::count());
        $this->assertGreaterThan(1000, Stock::where('ticker', 'BBCA')->first()->prices()->count());

        $bbca = Stock::where('ticker', 'BBCA')->first();
        $this->assertEquals($bbca->price, $bbca->prices()->orderByDesc('date')->first()->close);
        $this->assertNotNull($bbca->price_change_percent);

        $this->assertGreaterThanOrEqual(2, Stock::whereNull('pe_ratio')->count());
        $this->assertGreaterThanOrEqual(1, Stock::whereNull('revenue_growth')->count());
        $this->assertGreaterThanOrEqual(1, Stock::where('dividend_yield', 0)->count());
    }

    public function test_sync_is_idempotent(): void
    {
        $this->artisan('stocks:sync')->assertSuccessful();
        $stocks = Stock::count();
        $prices = StockPrice::count();

        $this->artisan('stocks:sync')->assertSuccessful();

        $this->assertSame($stocks, Stock::count());
        $this->assertSame($prices, StockPrice::count());
        $this->assertSame(2, MarketIndex::count());
    }

    public function test_ticker_option_limits_the_run(): void
    {
        $this->artisan('stocks:sync', ['--ticker' => ['BBCA', 'TLKM']])->assertSuccessful();

        $this->assertSame(2, Stock::count());
        $this->assertSame(0, MarketIndex::count());
    }

    public function test_unknown_ticker_fails(): void
    {
        $this->artisan('stocks:sync', ['--ticker' => ['NOPE']])->assertFailed();

        $this->assertSame(0, Stock::count());
    }

    public function test_provider_failure_aborts_and_keeps_stored_data(): void
    {
        $this->artisan('stocks:sync', ['--ticker' => ['AADI', 'BBCA']])->assertSuccessful();
        $before = Stock::where('ticker', 'AADI')->first()->price;

        $this->app->instance(StockDataProvider::class, new class implements StockDataProvider
        {
            public function quote(string $ticker): StockSnapshot
            {
                if ($ticker === 'ADMR') {
                    throw new StockDataUnavailableException('rate limited');
                }

                return new StockSnapshot($ticker, null, null, null, 1234.0, 1200.0, 1e13, 10.0, 1.0, 2.0, CarbonImmutable::today());
            }

            public function history(string $ticker, CarbonInterface $from): array
            {
                return [CarbonImmutable::today()->toDateString() => 1234.0];
            }

            public function index(string $symbol): ?IndexSnapshot
            {
                return null;
            }
        });

        $this->artisan('stocks:sync')
            ->expectsOutputToContain('Sync aborted: rate limited')
            ->assertFailed();

        $this->assertEquals(1234, Stock::where('ticker', 'AADI')->first()->price);
        $this->assertNotEquals($before, 1234);
        $this->assertNull(Stock::where('ticker', 'ADMR')->first());
        $this->assertNull(Stock::where('ticker', 'ADRO')->first());
        $this->assertNotNull(Stock::where('ticker', 'BBCA')->first(), 'previously stored stock is kept');
        $this->assertSame(0, MarketIndex::count());
    }
}
