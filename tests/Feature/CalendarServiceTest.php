<?php

namespace Tests\Feature;

use App\Enums\CalendarEntryType;
use App\Enums\CalendarScope;
use App\Enums\CorporateEventType;
use App\Models\CorporateEvent;
use App\Models\NewsItem;
use App\Models\Portfolio;
use App\Models\Stock;
use App\Models\StockQuote;
use App\Models\TradingDay;
use App\Models\User;
use App\Services\Calendar\CalendarService;
use App\Services\Portfolio\PortfolioService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CalendarServiceTest extends TestCase
{
    use RefreshDatabase;

    private Stock $bbca;

    private Stock $tlkm;

    private Stock $asii;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        $this->travelTo(CarbonImmutable::parse('2026-12-15 10:00:00', 'Asia/Jakarta'));
        $this->bbca = Stock::factory()->create(['ticker' => 'BBCA']);
        $this->tlkm = Stock::factory()->create(['ticker' => 'TLKM']);
        $this->asii = Stock::factory()->create(['ticker' => 'ASII']);

        $this->event($this->bbca, CorporateEventType::Dividend, '2026-12-18', 150.5);
        $this->event($this->tlkm, CorporateEventType::Earnings, '2026-12-17');
        $this->event($this->asii, CorporateEventType::Dividend, '2026-12-17', 80);
        $this->event($this->asii, CorporateEventType::Split, '2026-12-16');
        $this->event($this->bbca, CorporateEventType::Dividend, '2026-12-30', 10); // outside the 7-day window
        TradingDay::factory()->create(['date' => '2026-12-25', 'reason' => 'Christmas Day']);
        TradingDay::factory()->create(['date' => '2026-12-26', 'reason' => 'Saturday row']);
    }

    private function event(Stock $stock, CorporateEventType $type, string $date, ?float $amount = null): void
    {
        CorporateEvent::factory()->create(['stock_id' => $stock->id, 'type' => $type, 'date' => $date, 'amount' => $amount, 'ratio' => $type === CorporateEventType::Split ? '2:1' : null]);
    }

    private function upcoming(CalendarScope $scope = CalendarScope::All, ?User $user = null, string $to = '2026-12-22'): array
    {
        return app(CalendarService::class)->upcoming(CarbonImmutable::parse('2026-12-15'), CarbonImmutable::parse($to), $scope, $user);
    }

    public function test_cal_1_lists_ex_dividends_and_earnings_sorted_by_date_without_splits(): void
    {
        $entries = $this->upcoming();

        $this->assertSame(['2026-12-17', '2026-12-17', '2026-12-18'], array_column($entries, 'date'));
        $this->assertSame(['ASII', 'TLKM', 'BBCA'], array_column($entries, 'ticker'));
        $this->assertSame(CalendarEntryType::ExDividend, $entries[0]['type']);
        $this->assertSame(80.0, $entries[0]['amount']);
        $this->assertSame(CalendarEntryType::Earnings, $entries[1]['type']);
        $this->assertNull($entries[1]['amount']);
        $this->assertSame(150.5, $entries[2]['amount']);
    }

    public function test_cal_1_includes_idx_holidays_with_their_reason_and_skips_weekends(): void
    {
        $entries = $this->upcoming(to: '2026-12-31');

        $holidays = array_values(array_filter($entries, fn (array $e): bool => $e['type'] === CalendarEntryType::Holiday));
        $this->assertCount(1, $holidays);
        $this->assertSame('2026-12-25', $holidays[0]['date']);
        $this->assertSame('Christmas Day', $holidays[0]['reason']);
        $this->assertNull($holidays[0]['ticker']);
        $this->assertSame('2026-12-30', end($entries)['date']);
    }

    public function test_cal_1_the_range_is_inclusive_and_seven_days_excludes_later_events(): void
    {
        $this->assertCount(3, $this->upcoming(to: '2026-12-22'));
        $this->assertSame(['ASII', 'TLKM'], array_column($this->upcoming(to: '2026-12-17'), 'ticker'));
    }

    public function test_cal_1_watchlist_scope_lists_only_watchlist_stocks(): void
    {
        $user = User::factory()->create();
        $user->watchlistStocks()->attach($this->tlkm);

        $entries = $this->upcoming(CalendarScope::Watchlist, $user);

        $this->assertSame(['TLKM'], array_column($entries, 'ticker'));
        $this->assertSame([], $this->upcoming(CalendarScope::Watchlist, User::factory()->create()));
        $this->assertSame([], $this->upcoming(CalendarScope::Watchlist));
    }

    public function test_cal_1_portfolio_scope_lists_open_holdings_of_any_portfolio(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();
        StockQuote::factory()->create(['stock_id' => $this->bbca->id]);
        $service = app(PortfolioService::class);
        $service->recordTransaction($portfolio, ['stock_id' => $this->bbca->id, 'type' => 'buy', 'traded_on' => '2026-12-01', 'lots' => 1, 'price' => 9000]);
        $service->recordTransaction($portfolio, ['stock_id' => $this->asii->id, 'type' => 'buy', 'traded_on' => '2026-12-01', 'lots' => 1, 'price' => 5000]);
        $service->recordTransaction($portfolio, ['stock_id' => $this->asii->id, 'type' => 'sell', 'traded_on' => '2026-12-02', 'lots' => 1, 'price' => 5000]);

        $entries = $this->upcoming(CalendarScope::Portfolio, $user);

        $this->assertSame(['BBCA'], array_column($entries, 'ticker'));
    }

    public function test_cal_3_listing_updates_have_stocks_added_in_the_last_30_days_and_listing_event_news(): void
    {
        Stock::factory()->create(['ticker' => 'NEWW', 'created_at' => now()->subDays(5)]);
        Stock::factory()->create(['ticker' => 'EDGE', 'created_at' => now()->subDays(29)]);
        Stock::factory()->create(['ticker' => 'OLDD', 'created_at' => now()->subDays(31)]);
        Stock::factory()->inactive()->create(['ticker' => 'GONE', 'created_at' => now()->subDays(2)]);
        Stock::query()->whereIn('ticker', ['BBCA', 'TLKM', 'ASII'])->update(['created_at' => now()->subYear()]);
        $listing = NewsItem::factory()->listingEvent()->publishedAt(now()->subDays(3))->create();
        NewsItem::factory()->listingEvent()->publishedAt(now()->subDays(40))->create();
        NewsItem::factory()->publishedAt(now()->subDay())->create();

        $updates = app(CalendarService::class)->listingUpdates();

        $this->assertSame(['NEWW', 'EDGE'], $updates['stocks']->pluck('ticker')->all());
        $this->assertSame([$listing->id], $updates['news']->pluck('id')->all());
    }
}
