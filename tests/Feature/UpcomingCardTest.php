<?php

namespace Tests\Feature;

use App\Enums\CorporateEventType;
use App\Livewire\Home;
use App\Models\CorporateEvent;
use App\Models\Stock;
use App\Models\TradingDay;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

class UpcomingCardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-15 10:00', 'Asia/Jakarta'));
        $this->actingAs(User::factory()->create());
    }

    private function event(Stock $stock, CorporateEventType $type, string $date, ?float $amount = null): CorporateEvent
    {
        return CorporateEvent::factory()->create(['stock_id' => $stock->id, 'type' => $type, 'date' => $date, 'amount' => $amount]);
    }

    /** OV-1, section 13.2 */
    public function test_the_upcoming_card_lists_ex_dividends_earnings_and_holidays_in_the_next_7_days(): void
    {
        $bbca = Stock::factory()->create(['ticker' => 'BBCA']);
        $tlkm = Stock::factory()->create(['ticker' => 'TLKM']);
        $this->event($bbca, CorporateEventType::Dividend, '2026-12-17', 150.0);
        $this->event($tlkm, CorporateEventType::Earnings, '2026-12-16');
        TradingDay::factory()->create(['date' => '2026-12-21', 'reason' => 'Cuti Bersama', 'is_trading_day' => false]);

        $response = $this->get('/')->assertOk()->assertSeeHtml('data-card="upcoming"');

        $response->assertSeeHtml('data-upcoming="dividend"')->assertSeeHtml('data-upcoming="earnings"')->assertSeeHtml('data-upcoming="holiday"')
            ->assertSee('Upcoming')->assertSee('Ex-dividend')->assertSee('Earnings')->assertSee('Cuti Bersama')
            ->assertSee('17 Dec 2026')->assertSee('Rp 150.00')->assertSee('21 Dec 2026');
    }

    /** Section 13.2 */
    public function test_events_are_sorted_by_date_and_the_window_is_today_through_7_days_ahead(): void
    {
        $stock = Stock::factory()->create(['ticker' => 'BBCA']);
        $this->event($stock, CorporateEventType::Earnings, '2026-12-22');   // today + 7: included
        $this->event($stock, CorporateEventType::Dividend, '2026-12-15');   // today: included
        $this->event($stock, CorporateEventType::Earnings, '2026-12-23');   // today + 8: excluded
        $this->event($stock, CorporateEventType::Earnings, '2026-12-14');   // yesterday: excluded

        $upcoming = Livewire::test(Home::class)->viewData('upcoming');

        $this->assertSame(['2026-12-15', '2026-12-22'], $upcoming->map(fn ($event) => $event['date']->toDateString())->all());
        $this->assertSame(['dividend', 'earnings'], $upcoming->pluck('type')->all());
    }

    /** Section 13.2 */
    public function test_splits_inactive_stocks_and_trading_days_do_not_appear(): void
    {
        $active = Stock::factory()->create();
        $inactive = Stock::factory()->inactive()->create(['ticker' => 'GONE']);
        $this->event($active, CorporateEventType::Dividend, '2026-12-16', 10.0);
        $this->event($inactive, CorporateEventType::Dividend, '2026-12-16', 10.0);
        CorporateEvent::factory()->split()->create(['stock_id' => $active->id, 'date' => '2026-12-16']);
        TradingDay::factory()->create(['date' => '2026-12-17', 'is_trading_day' => true]);
        TradingDay::factory()->create(['date' => '2026-12-19', 'is_trading_day' => false, 'reason' => 'Saturday']);  // a weekend

        $upcoming = Livewire::test(Home::class)->viewData('upcoming');

        $this->assertCount(1, $upcoming);
        $this->assertSame($active->ticker, $upcoming->first()['ticker']);
    }

    /** Section 13.2 */
    public function test_an_empty_upcoming_card_says_so(): void
    {
        Livewire::test(Home::class)->assertSeeHtml('data-card="upcoming"')->assertSee('No events in the next 7 days.');
    }

    /** OV-2 */
    public function test_ov_2_the_card_links_to_the_calendar_only_when_the_route_exists(): void
    {
        $response = $this->get('/');

        if (Route::has('calendar')) {
            $response->assertSeeHtml('href="'.route('calendar').'"');
        } else {
            $response->assertDontSeeHtml('href="/calendar"');
        }
    }
}
