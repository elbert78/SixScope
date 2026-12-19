<?php

namespace Tests\Feature;

use App\Enums\CorporateEventType;
use App\Http\Middleware\RefreshMarketData;
use App\Models\CorporateEvent;
use App\Models\MarketIndex;
use App\Models\RatioSnapshot;
use App\Models\Stock;
use App\Models\StockQuote;
use App\Models\StockRatio;
use App\Models\User;
use App\Services\MarketData\MarketSnapshotService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\FakesMarketData;
use Tests\TestCase;

class MarketSnapshotTest extends TestCase
{
    use FakesMarketData, RefreshDatabase;

    private const SCANNER = 'scanner.tradingview.com';

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpMarketData();
        config(['universe.lq45' => ['BBCA' => ['name' => 'Bank Central Asia Tbk', 'sector' => 'Financial Services']]]);
    }

    /**
     * @return list<array{s: string, d: list<mixed>}>
     */
    private function market(): array
    {
        return [
            $this->scannerRow('BBCA', [
                'description' => 'PT Bank Central Asia Tbk', 'close' => 5700, 'change_abs' => 25, 'open' => 5675, 'high' => 5750, 'low' => 5625,
                'volume' => 94328100, 'Value.Traded' => 537670170000, 'market_cap_basic' => 714995271875000,
                'sector' => 'Finance', 'industry' => 'Major Banks',
                'price_earnings_ttm' => 11.8, 'price_book_fq' => 2.47, 'price_sales_current' => 6.03,
                'earnings_per_share_basic_ttm' => 482.8, 'book_value_per_share_fq' => 2307.19, 'dps_common_stock_prim_issue_fy' => 336,
                'return_on_equity' => 21.2, 'return_on_assets' => 3.73, 'operating_margin' => 63.56, 'net_margin' => 51.39,
                'total_revenue_yoy_growth_ttm' => 2.47, 'net_income_yoy_growth_ttm' => 3.84,
                'debt_to_equity' => 0.0213, 'current_ratio' => 0.1517, 'total_debt' => 6058691000000,
                'dividends_yield_current' => 6.22, 'dividend_payout_ratio_ttm' => 74.77,
                'price_52_week_high' => 8250, 'price_52_week_low' => 4740, 'average_volume_90d_calc' => 188685874.44, 'beta_1_year' => 0.7157,
                'total_shares_outstanding' => 122841701300, 'float_shares_outstanding' => 46561181410.5,
            ]),
            $this->scannerRow('NEWC', ['description' => 'PT New Company Tbk', 'close' => 250, 'change_abs' => -5, 'sector' => 'Technology Services', 'industry' => 'Packaged Software']),
            $this->scannerRow('IDX:COMPOSITE', ['description' => 'IDX Composite Index', 'close' => 5076.005, 'change_abs' => -44.498]),
            $this->scannerRow('IDX:LQ45', ['description' => 'IDX LQ45 Index', 'close' => 530.75, 'change_abs' => -5.544]),
        ];
    }

    private function scannerRequests(): int
    {
        return $this->requestCount(self::SCANNER);
    }

    public function test_a_refresh_writes_quotes_ratios_profile_and_snapshot_through_in_stored_units(): void
    {
        $this->fakeTradingView($this->market());

        app(MarketSnapshotService::class)->ensureFresh();

        $stock = Stock::where('ticker', 'BBCA')->firstOrFail();
        $this->assertSame('Finance', $stock->sector);
        $this->assertSame('Major Banks', $stock->industry);
        $this->assertTrue($stock->isBank());
        $this->assertSame('Bank Central Asia Tbk', $stock->name, 'the hand-kept LQ45 name wins');
        $this->assertEquals(5700.0, $stock->price);
        $this->assertEquals(5675.0, $stock->previous_close, 'close minus change_abs');
        $this->assertEquals(7.14995271875e14, $stock->market_cap);
        $this->assertSame('2026-12-15', $stock->data_date->toDateString());
        $this->assertTrue($stock->is_active);
        $this->assertTrue($stock->is_lq45);

        $quote = StockQuote::where('stock_id', $stock->id)->firstOrFail();
        $this->assertEquals(5700.0, $quote->price);
        $this->assertEquals(5675.0, $quote->open);
        $this->assertEquals(5750.0, $quote->high);
        $this->assertEquals(5625.0, $quote->low);
        $this->assertSame(94328100, $quote->volume);
        $this->assertEquals(537670170000.0, $quote->value);
        $this->assertEquals(5675.0, $quote->previous_close);

        $ratios = StockRatio::where('stock_id', $stock->id)->firstOrFail();
        $this->assertEquals(11.8, $ratios->pe);
        $this->assertEquals(2.47, $ratios->pbv);
        $this->assertEquals(6.03, $ratios->ps);
        $this->assertEquals(482.8, $ratios->eps);
        $this->assertEquals(21.2, $ratios->roe, 'percent, not a fraction');
        $this->assertEquals(0.0213, $ratios->der, 'a plain ratio');
        $this->assertEquals(6.22, $ratios->dividend_yield);
        $this->assertEquals(74.77, $ratios->payout_ratio);
        $this->assertEquals(8250.0, $ratios->week52_high);
        $this->assertSame(188685874, $ratios->avg_volume_3m);
        $this->assertEquals(0.7157, $ratios->beta);
        $this->assertEqualsWithDelta(100 / 11.8, $ratios->earnings_yield, 0.001);
        $this->assertNull($ratios->ev_ebitda, 'the scanner has none for a bank');
        $this->assertEquals(5700.0, $ratios->price);

        $snapshot = RatioSnapshot::where('stock_id', $stock->id)->firstOrFail();
        $this->assertSame('2026-12-15', $snapshot->date->toDateString());
        $this->assertEquals(11.8, $snapshot->pe);
        $this->assertEquals(2307.19, $snapshot->bvps);
    }

    public function test_new_tickers_are_created_with_the_scanner_name_and_are_not_lq45(): void
    {
        $this->fakeTradingView($this->market());

        app(MarketSnapshotService::class)->ensureFresh();

        $new = Stock::where('ticker', 'NEWC')->firstOrFail();
        $this->assertSame('PT New Company Tbk', $new->name);
        $this->assertSame('Technology Services', $new->sector);
        $this->assertTrue($new->is_active);
        $this->assertFalse($new->is_lq45);
        $this->assertEquals(255.0, $new->previous_close);
        $this->assertSame(2, Stock::count(), 'index rows are never stocks');
    }

    public function test_an_existing_name_is_kept_and_a_scanner_null_keeps_the_stored_value(): void
    {
        $stock = Stock::factory()->create(['ticker' => 'NEWC', 'name' => 'Kept Name', 'sector' => 'Old']);
        StockRatio::factory()->for($stock)->create(['ev_ebitda' => 7.5, 'net_income_cagr_3y' => 12.5, 'pe' => 3.0]);
        $this->fakeTradingView($this->market());

        app(MarketSnapshotService::class)->ensureFresh();

        $ratios = $stock->refresh()->ratios;
        $this->assertSame('Kept Name', $stock->name);
        $this->assertSame('Technology Services', $stock->sector);
        $this->assertEquals(7.5, $ratios->ev_ebitda, 'null from the scanner does not erase a value Yahoo filled');
        $this->assertEquals(12.5, $ratios->net_income_cagr_3y, 'columns the scanner lacks are untouched');
        $this->assertEquals(3.0, $ratios->pe, 'null from the scanner keeps the stored value');
    }

    public function test_indices_are_updated_from_their_scanner_symbols(): void
    {
        $this->fakeTradingView($this->market());

        app(MarketSnapshotService::class)->ensureFresh();

        $ihsg = MarketIndex::where('symbol', '^JKSE')->firstOrFail();
        $this->assertEquals(5076.005, $ihsg->value);
        $this->assertEqualsWithDelta(5120.503, $ihsg->previous_close, 0.0001);
        $this->assertSame('IHSG (Jakarta Composite)', $ihsg->name);
        $this->assertEquals(530.75, MarketIndex::where('symbol', '^JKLQ45')->firstOrFail()->value);
    }

    public function test_as_of_is_ten_minutes_ago_during_the_session_and_the_close_afterwards(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-15 11:00:00', 'Asia/Jakarta'));
        $this->fakeTradingView($this->market());

        app(MarketSnapshotService::class)->ensureFresh();

        $this->assertSame('10:50', Stock::where('ticker', 'BBCA')->firstOrFail()->as_of->setTimezone('Asia/Jakarta')->format('H:i'));

        $this->travelTo(CarbonImmutable::parse('2026-12-15 20:00:00', 'Asia/Jakarta'));
        app(MarketSnapshotService::class)->ensureFresh(force: true);

        $this->assertSame('16:00', Stock::where('ticker', 'BBCA')->firstOrFail()->as_of->setTimezone('Asia/Jakarta')->format('H:i'));
        $this->assertSame('2026-12-15', Stock::where('ticker', 'BBCA')->firstOrFail()->data_date->toDateString());
    }

    public function test_a_fresh_snapshot_is_not_fetched_again_until_the_ttl_passes(): void
    {
        $this->fakeTradingView($this->market());
        $service = app(MarketSnapshotService::class);

        $service->ensureFresh();
        $requests = $this->scannerRequests();
        $this->travelTo(now()->addSeconds(100));
        $service->ensureFresh();

        $this->assertSame($requests, $this->scannerRequests());

        $this->travelTo(now()->addSeconds(30));
        $service->ensureFresh();

        $this->assertGreaterThan($requests, $this->scannerRequests());
    }

    public function test_a_failure_keeps_the_old_data_backs_off_and_never_throws(): void
    {
        $this->fakeTradingView($this->market());
        $service = app(MarketSnapshotService::class);
        $service->ensureFresh();

        $this->travelTo(now()->addMinutes(5));
        $this->fakeTradingViewFailing(503);
        $service->ensureFresh();

        $this->assertEquals(5700.0, Stock::where('ticker', 'BBCA')->firstOrFail()->price);
        $status = $service->status();
        $this->assertStringContainsString('HTTP 503', $status['error']);
        $this->assertNotNull($status['failed_at']);
        $this->assertNotNull($status['refreshed_at']);

        $failedRequests = $this->scannerRequests();
        $this->travelTo(now()->addSeconds(30));
        $service->ensureFresh();
        $this->assertSame($failedRequests, $this->scannerRequests(), 'inside the backoff');

        $this->fakeTradingView([$this->scannerRow('BBCA', ['close' => 6000, 'change_abs' => 0])]);
        $this->travelTo(now()->addSeconds(31));
        $service->ensureFresh();

        $this->assertEquals(6000.0, Stock::where('ticker', 'BBCA')->firstOrFail()->price);
        $this->assertNull($service->status()['error']);
    }

    public function test_an_empty_response_is_a_failure(): void
    {
        $this->fakeTradingView([]);

        app(MarketSnapshotService::class)->ensureFresh();

        $this->assertSame(0, Stock::count());
        $this->assertNotNull(app(MarketSnapshotService::class)->status()['error']);
    }

    public function test_a_request_does_not_refresh_while_another_holds_the_lock_and_data_exists(): void
    {
        $this->fakeTradingView($this->market());
        $service = app(MarketSnapshotService::class);
        $service->ensureFresh();
        $this->travelTo(now()->addMinutes(5));
        $requests = $this->scannerRequests();

        $lock = Cache::lock('market-snapshot:lock', 60);
        $this->assertTrue($lock->get());

        $service->ensureFresh();

        $this->assertSame($requests, $this->scannerRequests());
        $this->assertSame(2, Stock::count());
    }

    public function test_a_partial_response_never_deactivates_stocks_but_a_complete_one_does(): void
    {
        $gone = Stock::factory()->create(['ticker' => 'GONE', 'is_active' => true]);
        $added = Stock::factory()->addedBy(User::factory()->create())->create(['ticker' => 'ADDD', 'is_active' => true]);
        $this->fakeTradingView($this->market());
        $service = app(MarketSnapshotService::class);

        $service->ensureFresh();

        $this->assertTrue($gone->refresh()->is_active, 'two rows is not a complete response');

        config(['stockdata.tradingview.complete_rows' => 2]);
        $service->ensureFresh(force: true);

        $this->assertFalse($gone->refresh()->is_active);
        $this->assertTrue($added->refresh()->is_active, 'Admin-added tickers are never marked Inactive');
        $this->assertTrue(Stock::where('ticker', 'BBCA')->firstOrFail()->is_active);
    }

    public function test_a_stock_that_returns_to_the_scanner_becomes_active_again(): void
    {
        $stock = Stock::factory()->inactive()->create(['ticker' => 'NEWC']);
        $this->fakeTradingView($this->market());

        app(MarketSnapshotService::class)->ensureFresh();

        $this->assertTrue($stock->refresh()->is_active);
    }

    public function test_the_middleware_refreshes_on_page_loads_and_livewire_updates_only_when_enabled(): void
    {
        $this->fakeTradingView($this->market());
        $middleware = app(RefreshMarketData::class);
        $next = fn (): Response => new Response('ok');

        config(['stockdata.live_refresh' => false]);
        $middleware->handle(Request::create('/markets'), $next);
        $this->assertSame(0, $this->scannerRequests());

        config(['stockdata.live_refresh' => true]);
        $middleware->handle(Request::create('/markets', 'POST'), $next);
        $this->assertSame(0, $this->scannerRequests(), 'a plain POST does not refresh');

        $update = Request::create('/livewire/update', 'POST');
        $update->headers->set('X-Livewire', '1');
        $middleware->handle($update, $next);
        $this->assertGreaterThan(0, $this->scannerRequests(), 'a Livewire update does');
        $this->assertSame(2, Stock::count());
    }

    public function test_the_middleware_is_in_the_web_group_so_pages_and_livewire_updates_pass_through_it(): void
    {
        $this->assertContains(RefreshMarketData::class, app('router')->getMiddlewareGroups()['web']);

        Route::middleware('web')->get('/_probe', fn () => 'ok');
        config(['stockdata.live_refresh' => true]);
        $this->fakeTradingView($this->market());

        $this->get('/_probe')->assertOk();

        $this->assertSame(2, Stock::count());
        Http::assertSent(fn ($request) => str_contains($request->url(), self::SCANNER));
    }

    private function wibTimestamp(string $date): int
    {
        return CarbonImmutable::parse("{$date} 18:59", 'Asia/Jakarta')->getTimestamp();
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function refreshWith(array $values): void
    {
        $this->fakeTradingView([$this->scannerRow('BBCA', ['close' => 5700, 'change_abs' => 25] + $values)]);
        app(MarketSnapshotService::class)->ensureFresh(force: true);
    }

    public function test_upcoming_events_and_the_last_ex_dividend_date_are_written_for_the_universe(): void
    {
        $this->refreshWith([
            'earnings_release_next_date' => $this->wibTimestamp('2027-01-28'),
            'dividend_ex_date_upcoming' => $this->wibTimestamp('2026-12-23'),
            'dividend_amount_upcoming' => 116.5,
            'dividend_ex_date_recent' => $this->wibTimestamp('2026-06-29'),
        ]);

        $stock = Stock::where('ticker', 'BBCA')->firstOrFail();
        $earnings = CorporateEvent::where(['stock_id' => $stock->id, 'type' => CorporateEventType::Earnings->value])->sole();
        $dividend = CorporateEvent::where(['stock_id' => $stock->id, 'type' => CorporateEventType::Dividend->value])->sole();
        $this->assertSame('2027-01-28', $earnings->date->toDateString());
        $this->assertSame('2026-12-23', $dividend->date->toDateString());
        $this->assertEquals(116.5, $dividend->amount);
        $this->assertSame('2026-06-29', $stock->ratios->last_ex_dividend_date->toDateString());

        // An unchanged refresh writes nothing new.
        $ids = CorporateEvent::pluck('id')->all();
        $this->refreshWith([
            'earnings_release_next_date' => $this->wibTimestamp('2027-01-28'),
            'dividend_ex_date_upcoming' => $this->wibTimestamp('2026-12-23'),
            'dividend_amount_upcoming' => 116.5,
        ]);
        $this->assertSame($ids, CorporateEvent::pluck('id')->all());
        $this->assertSame('2026-06-29', $stock->refresh()->ratios->last_ex_dividend_date->toDateString(), 'a null scanner value keeps the stored date');
    }

    public function test_a_moved_upcoming_date_replaces_the_old_one_but_past_events_and_dividends_with_amounts_stay(): void
    {
        $this->refreshWith([]);
        $stock = Stock::where('ticker', 'BBCA')->firstOrFail();
        CorporateEvent::factory()->create(['stock_id' => $stock->id, 'type' => CorporateEventType::Earnings, 'date' => '2026-10-20', 'amount' => null]);
        CorporateEvent::factory()->create(['stock_id' => $stock->id, 'type' => CorporateEventType::Earnings, 'date' => '2027-01-20', 'amount' => null]);
        CorporateEvent::factory()->create(['stock_id' => $stock->id, 'type' => CorporateEventType::Dividend, 'date' => '2026-12-20', 'amount' => null]);
        CorporateEvent::factory()->create(['stock_id' => $stock->id, 'type' => CorporateEventType::Dividend, 'date' => '2026-12-30', 'amount' => 90]);
        CorporateEvent::factory()->create(['stock_id' => $stock->id, 'type' => CorporateEventType::Dividend, 'date' => '2026-12-23', 'amount' => null]);

        $this->refreshWith([
            'earnings_release_next_date' => $this->wibTimestamp('2027-01-28'),
            'dividend_ex_date_upcoming' => $this->wibTimestamp('2026-12-23'),
            'dividend_amount_upcoming' => 116,
        ]);

        $dates = fn (CorporateEventType $type): array => CorporateEvent::where(['stock_id' => $stock->id, 'type' => $type->value])->orderBy('date')->get()->map(fn ($event) => $event->date->toDateString())->all();
        $this->assertSame(['2026-10-20', '2027-01-28'], $dates(CorporateEventType::Earnings), 'past earnings stay, the stale upcoming one is replaced');
        $this->assertSame(['2026-12-23', '2026-12-30'], $dates(CorporateEventType::Dividend), 'the amount-less guess is replaced, the dividend with an amount stays');
        $this->assertEquals(116, CorporateEvent::where(['stock_id' => $stock->id, 'type' => 'dividend', 'date' => '2026-12-23'])->value('amount'), 'the amount fills the same-day guess');
    }

    public function test_a_scanner_without_upcoming_dates_keeps_the_stored_upcoming_events_and_past_dates_are_ignored(): void
    {
        $this->refreshWith([]);
        $stock = Stock::where('ticker', 'BBCA')->firstOrFail();
        CorporateEvent::factory()->create(['stock_id' => $stock->id, 'type' => CorporateEventType::Earnings, 'date' => '2027-01-20', 'amount' => null]);

        $this->refreshWith(['earnings_release_next_date' => $this->wibTimestamp('2026-12-01'), 'dividend_ex_date_upcoming' => $this->wibTimestamp('2026-12-10'), 'dividend_amount_upcoming' => 50]);

        $this->assertSame(['2027-01-20'], CorporateEvent::pluck('date')->map(fn ($date) => $date->toDateString())->all());
    }
}
