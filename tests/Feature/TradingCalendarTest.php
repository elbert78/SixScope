<?php

namespace Tests\Feature;

use App\Models\TradingDay;
use App\Services\MarketData\TradingCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakesMarketData;
use Tests\TestCase;

class TradingCalendarTest extends TestCase
{
    use FakesMarketData, RefreshDatabase;

    private TradingCalendar $calendar;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpMarketData();
        $this->calendar = app(TradingCalendar::class);
    }

    private function wib(string $datetime): CarbonImmutable
    {
        return CarbonImmutable::parse($datetime, 'Asia/Jakarta');
    }

    public function test_data_9_holidays_load_on_request_and_malformed_rows_are_skipped(): void
    {
        config(['stockdata.live_refresh' => true]);
        $this->fakeGithub();

        $this->calendar->isTradingDay($this->wib('2026-12-15'));

        $this->assertSame(3, TradingDay::count());
        $christmas = TradingDay::where('date', '2026-12-25')->firstOrFail();
        $this->assertFalse($christmas->is_trading_day);
        $this->assertSame('Christmas Day', $christmas->reason);
        $this->assertSame(1, $this->requestCount('holidays.csv'));
    }

    public function test_data_9_holidays_are_not_fetched_again_for_a_week(): void
    {
        config(['stockdata.live_refresh' => true]);
        $this->fakeGithub();

        $this->calendar->isTradingDay($this->wib('2026-12-15'));
        app(TradingCalendar::class)->isTradingDay($this->wib('2026-12-15'));
        $this->calendar->previousTradingDay($this->wib('2026-12-15'));
        $this->assertSame(1, $this->requestCount('holidays.csv'));

        $this->travelTo(now()->addDays(6));
        app(TradingCalendar::class)->isTradingDay($this->wib('2026-12-21'));
        $this->assertSame(1, $this->requestCount('holidays.csv'));

        $this->travelTo(now()->addDays(2));
        app(TradingCalendar::class)->isTradingDay($this->wib('2026-12-21'));
        $this->assertSame(2, $this->requestCount('holidays.csv'));
        $this->assertSame(3, TradingDay::count(), 'existing rows are updated, not duplicated');
    }

    public function test_data_9_a_year_without_holidays_loads_at_once(): void
    {
        config(['stockdata.live_refresh' => true]);
        $this->fakeGithub();
        Cache::forever('trading-calendar:loaded-at', now()->getTimestamp());

        $this->calendar->isTradingDay($this->wib('2026-12-15'));

        $this->assertSame(1, $this->requestCount('holidays.csv'), 'loaded-at is recent but no holiday of this year is stored');
    }

    public function test_data_9_a_failed_download_keeps_existing_holidays_and_never_throws(): void
    {
        config(['stockdata.live_refresh' => true]);
        Http::fake(['raw.githubusercontent.com/*' => Http::response('', 429)]);
        TradingDay::factory()->create(['date' => '2026-12-25']);

        $this->assertFalse($this->calendar->isTradingDay($this->wib('2026-12-25')));
        app(TradingCalendar::class)->isTradingDay($this->wib('2026-12-25'));

        $this->assertSame(1, TradingDay::count());
        $this->assertSame([], $this->sleeper->sleeps);
        $this->assertSame(1, $this->requestCount('holidays.csv'), 'a failure is not retried at once');
    }

    public function test_data_9_nothing_is_fetched_when_live_refresh_is_off(): void
    {
        $this->calendar->isTradingDay($this->wib('2026-12-15'));

        Http::assertNothingSent();
    }

    public function test_data_9_weekends_and_holidays_are_not_trading_days(): void
    {
        config(['stockdata.live_refresh' => true]);
        $this->fakeGithub();

        $this->assertTrue($this->calendar->isTradingDay($this->wib('2026-12-15')));  // Tuesday
        $this->assertTrue($this->calendar->isTradingDay($this->wib('2026-12-23')));  // Wednesday
        $this->assertFalse($this->calendar->isTradingDay($this->wib('2026-12-19'))); // Saturday
        $this->assertFalse($this->calendar->isTradingDay($this->wib('2026-12-20'))); // Sunday
        $this->assertFalse($this->calendar->isTradingDay($this->wib('2026-12-25'))); // Friday holiday
        $this->assertFalse($this->calendar->isTradingDay($this->wib('2026-12-24'))); // joint leave
    }

    public function test_data_9_a_row_marked_trading_overrides_nothing_but_a_weekend(): void
    {
        TradingDay::factory()->create(['date' => '2026-12-15', 'is_trading_day' => true]);
        TradingDay::factory()->create(['date' => '2026-12-19', 'is_trading_day' => true]);

        $this->assertTrue($this->calendar->isTradingDay($this->wib('2026-12-15')));
        $this->assertFalse($this->calendar->isTradingDay($this->wib('2026-12-19')));
    }

    public function test_data_9_session_hours_monday_to_thursday(): void
    {
        $this->assertFalse($this->calendar->isSessionOpen($this->wib('2026-12-15 08:59')));
        $this->assertTrue($this->calendar->isSessionOpen($this->wib('2026-12-15 09:00')));
        $this->assertTrue($this->calendar->isSessionOpen($this->wib('2026-12-15 11:59')));
        $this->assertFalse($this->calendar->isSessionOpen($this->wib('2026-12-15 12:00')));
        $this->assertFalse($this->calendar->isSessionOpen($this->wib('2026-12-15 13:29')));
        $this->assertTrue($this->calendar->isSessionOpen($this->wib('2026-12-15 13:30')));
        $this->assertTrue($this->calendar->isSessionOpen($this->wib('2026-12-15 15:49')));
        $this->assertFalse($this->calendar->isSessionOpen($this->wib('2026-12-15 15:50')));
        $this->assertFalse($this->calendar->isSessionOpen($this->wib('2026-12-15 16:15')));
    }

    public function test_data_9_friday_sessions_are_shorter_and_start_later_after_lunch(): void
    {
        // 2026-12-18 is a Friday.
        $this->assertTrue($this->calendar->isSessionOpen($this->wib('2026-12-18 09:00')));
        $this->assertTrue($this->calendar->isSessionOpen($this->wib('2026-12-18 11:29')));
        $this->assertFalse($this->calendar->isSessionOpen($this->wib('2026-12-18 11:30')));
        $this->assertFalse($this->calendar->isSessionOpen($this->wib('2026-12-18 13:30')));
        $this->assertFalse($this->calendar->isSessionOpen($this->wib('2026-12-18 13:59')));
        $this->assertTrue($this->calendar->isSessionOpen($this->wib('2026-12-18 14:00')));
        $this->assertTrue($this->calendar->isSessionOpen($this->wib('2026-12-18 15:49')));
        $this->assertFalse($this->calendar->isSessionOpen($this->wib('2026-12-18 15:50')));
    }

    public function test_data_9_no_session_on_holidays_or_weekends_and_utc_input_is_read_in_wib(): void
    {
        TradingDay::factory()->create(['date' => '2026-12-25']);

        $this->assertFalse($this->calendar->isSessionOpen($this->wib('2026-12-25 10:00')));
        $this->assertFalse($this->calendar->isSessionOpen($this->wib('2026-12-19 10:00')));
        // 03:00 UTC on Tuesday is 10:00 WIB.
        $this->assertTrue($this->calendar->isSessionOpen(CarbonImmutable::parse('2026-12-15 03:00', 'UTC')));
        // 23:00 UTC on Monday is already Tuesday 06:00 WIB: closed.
        $this->assertFalse($this->calendar->isSessionOpen(CarbonImmutable::parse('2026-12-14 23:00', 'UTC')));
    }

    public function test_data_9_previous_trading_day_skips_weekends_and_holidays(): void
    {
        config(['stockdata.live_refresh' => true]);
        $this->fakeGithub();

        $this->assertSame('2026-12-14', $this->calendar->previousTradingDay($this->wib('2026-12-15'))->toDateString());
        $this->assertSame('2026-12-18', $this->calendar->previousTradingDay($this->wib('2026-12-21'))->toDateString());
        // Mon 12-28 -> Fri 12-25 holiday, 24 joint leave, so Wed 12-23.
        $this->assertSame('2026-12-23', $this->calendar->previousTradingDay($this->wib('2026-12-28'))->toDateString());
    }

    public function test_data_15_last_trading_days_counts_back_over_holidays(): void
    {
        TradingDay::factory()->create(['date' => '2026-12-11']);

        $days = array_map(fn ($day) => $day->toDateString(), $this->calendar->lastTradingDays($this->wib('2026-12-15'), 5));

        $this->assertSame(['2026-12-15', '2026-12-14', '2026-12-10', '2026-12-09', '2026-12-08'], $days);
    }
}
