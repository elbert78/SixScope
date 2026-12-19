<?php

namespace Tests\Feature;

use App\Enums\AlertStatus;
use App\Enums\AlertType;
use App\Enums\CorporateEventType;
use App\Events\NewsItemTagged;
use App\Models\Alert;
use App\Models\CorporateEvent;
use App\Models\NewsItem;
use App\Models\Stock;
use App\Models\StockPrice;
use App\Models\StockQuote;
use App\Models\StockRatio;
use App\Models\User;
use App\Notifications\AlertTriggered;
use App\Services\Alerts\AlertEvaluator;
use App\Services\Alerts\AlertService;
use App\Services\MarketData\MarketSnapshotService;
use App\Services\StockData\TradingView\TradingViewScanner;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\Support\FakesMarketData;
use Tests\TestCase;

class AlertTest extends TestCase
{
    use FakesMarketData, RefreshDatabase;

    private User $user;

    private Stock $stock;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        $this->travelTo(CarbonImmutable::parse('2026-12-15 11:00:00', 'Asia/Jakarta'));
        $this->user = User::factory()->create();
        $this->stock = Stock::factory()->create(['ticker' => 'BBCA']);
        $this->quote(price: 9000, previousClose: 9000, volume: 1_000_000);
    }

    private function quote(float $price, float $previousClose, int $volume, ?\DateTimeInterface $asOf = null): void
    {
        StockQuote::updateOrCreate(['stock_id' => $this->stock->id], [
            'price' => $price, 'previous_close' => $previousClose, 'volume' => $volume, 'value' => $price * $volume, 'as_of' => $asOf ?? now(),
        ]);
        $this->stock->unsetRelation('quote');
    }

    private function alert(AlertType $type, ?float $threshold = null, array $state = []): Alert
    {
        return Alert::factory()->for($this->user)->for($this->stock)->ofType($type, $threshold)->state($state)->create();
    }

    private function evaluate(): int
    {
        return app(AlertEvaluator::class)->evaluateAfterQuoteRefresh();
    }

    public function test_alt_1_price_above_fires_at_or_above_the_target_then_disarms(): void
    {
        $alert = $this->alert(AlertType::PriceAbove, 9100);

        $this->assertSame(0, $this->evaluate());
        $this->assertSame(AlertStatus::Armed, $alert->fresh()->status);

        $this->quote(9100, 9000, 1);
        $this->assertSame(1, $this->evaluate());
        $this->assertSame(AlertStatus::Triggered, $alert->fresh()->status);
        $this->assertNotNull($alert->fresh()->last_triggered_at);

        $this->quote(9500, 9000, 1);
        $this->assertSame(0, $this->evaluate());
        $this->assertSame(1, $this->user->notifications()->count());
    }

    public function test_alt_1_price_below_fires_at_or_below_the_target(): void
    {
        $alert = $this->alert(AlertType::PriceBelow, 8800);

        $this->quote(8801, 9000, 1);
        $this->assertSame(0, $this->evaluate());

        $this->quote(8800, 9000, 1);
        $this->assertSame(1, $this->evaluate());
        $this->assertSame(AlertStatus::Triggered, $alert->fresh()->status);
    }

    public function test_alt_1_daily_move_uses_the_absolute_change_and_fires_once_per_trading_day(): void
    {
        $alert = $this->alert(AlertType::DailyMove, 5);

        $this->quote(9400, 9000, 1); // +4.44%
        $this->assertSame(0, $this->evaluate());

        $this->quote(9450, 9000, 1); // +5.00%
        $this->assertSame(1, $this->evaluate());
        $this->assertSame(AlertStatus::Armed, $alert->fresh()->status);
        $this->assertSame('2026-12-15', $alert->fresh()->last_triggered_on->toDateString());

        $this->quote(8000, 9000, 1);
        $this->assertSame(0, $this->evaluate(), 'at most once per Trading Day');

        $this->travelTo(CarbonImmutable::parse('2026-12-16 11:00:00', 'Asia/Jakarta'));
        $this->quote(8000, 9000, 1); // -11.1%, a fall also counts
        $this->assertSame(1, $this->evaluate());
        $this->assertSame(2, $this->user->notifications()->count());
    }

    public function test_alt_1_daily_move_ignores_a_quote_from_an_earlier_day(): void
    {
        $this->alert(AlertType::DailyMove, 5);
        $this->quote(9900, 9000, 1, CarbonImmutable::parse('2026-12-14 15:00:00', 'Asia/Jakarta'));

        $this->assertSame(0, $this->evaluate());
    }

    public function test_alt_1_volume_spike_compares_with_the_three_month_average_and_fires_once_per_day(): void
    {
        StockRatio::factory()->create(['stock_id' => $this->stock->id, 'avg_volume_3m' => 1_000_000]);
        $alert = $this->alert(AlertType::VolumeSpike, 2);

        $this->quote(9000, 9000, 1_999_999);
        $this->assertSame(0, $this->evaluate());

        $this->quote(9000, 9000, 2_000_000);
        $this->assertSame(1, $this->evaluate());
        $this->assertSame(AlertStatus::Armed, $alert->fresh()->status);

        $this->quote(9000, 9000, 5_000_000);
        $this->assertSame(0, $this->evaluate());
    }

    public function test_alt_1_volume_spike_never_uses_daily_bars_so_without_an_average_it_does_not_fire(): void
    {
        foreach (range(1, 6) as $day) {
            StockPrice::factory()->create(['stock_id' => $this->stock->id, 'date' => "2026-12-0{$day}", 'volume' => 1_000_000]);
        }
        $this->alert(AlertType::VolumeSpike, 3);

        $this->quote(9000, 9000, 9_000_000);

        $this->assertSame(0, $this->evaluate());
        $this->assertSame(0, Http::recorded()->count());
    }

    public function test_alt_1_ex_dividend_soon_fires_within_n_days_then_disarms(): void
    {
        $alert = $this->alert(AlertType::ExDividendSoon, 3);
        CorporateEvent::factory()->create(['stock_id' => $this->stock->id, 'type' => CorporateEventType::Dividend, 'date' => '2026-12-19', 'amount' => 100]);

        $this->assertSame(0, $this->evaluate(), '4 days away');

        $this->travelTo(CarbonImmutable::parse('2026-12-16 11:00:00', 'Asia/Jakarta'));
        $this->assertSame(1, $this->evaluate());
        $this->assertSame(AlertStatus::Triggered, $alert->fresh()->status);

        $notification = $this->user->notifications()->sole();
        $this->assertEquals(3, $notification->data['observed']);
        $this->assertSame(0, $this->evaluate());
    }

    public function test_alt_1_ex_dividend_soon_ignores_past_events(): void
    {
        $this->alert(AlertType::ExDividendSoon, 30);
        CorporateEvent::factory()->create(['stock_id' => $this->stock->id, 'type' => CorporateEventType::Dividend, 'date' => '2026-12-10', 'amount' => 100]);

        $this->assertSame(0, $this->evaluate());
    }

    public function test_alt_4_a_disarmed_alert_does_not_fire_and_rearming_makes_it_fire_again(): void
    {
        $alert = $this->alert(AlertType::PriceAbove, 8000);
        $service = app(AlertService::class);

        $service->disarm($alert);
        $this->assertSame(0, $this->evaluate());

        $service->rearm($alert);
        $this->assertSame(1, $this->evaluate());
        $this->assertSame(0, $this->evaluate());

        $service->rearm($alert);
        $this->assertSame(1, $this->evaluate());
        $this->assertSame(2, $this->user->notifications()->count());
    }

    public function test_alt_3_the_notification_payload_is_data_for_the_ui_to_render(): void
    {
        $this->alert(AlertType::PriceAbove, 8000);
        $this->evaluate();

        $notification = $this->user->notifications()->sole();

        $this->assertSame(AlertTriggered::class, $notification->type);
        $this->assertSame('price_above', $notification->data['type']);
        $this->assertSame('BBCA', $notification->data['ticker']);
        $this->assertEquals(8000, $notification->data['threshold']);
        $this->assertEquals(9000, $notification->data['observed']);
        $this->assertNull($notification->data['headline']);
        $this->assertArrayHasKey('triggered_at', $notification->data);
        $this->assertSame(1, $this->user->unreadNotifications()->count());
    }

    public function test_alt_6_notifications_use_only_the_database_channel(): void
    {
        $this->assertSame(['database'], (new AlertTriggered($this->alert(AlertType::PriceAbove, 1)))->via($this->user));
    }

    public function test_alt_4_news_alert_notifies_once_per_news_item_and_stays_armed(): void
    {
        $alert = $this->alert(AlertType::News);
        $other = Stock::factory()->create();
        $item = NewsItem::factory()->create(['headline' => 'BBCA raih laba', 'url' => 'https://example.test/a']);

        NewsItemTagged::dispatch($item, [$this->stock->id, $other->id]);
        NewsItemTagged::dispatch($item, [$this->stock->id]);

        $notification = $this->user->notifications()->sole();
        $this->assertSame('news', $notification->data['type']);
        $this->assertSame('BBCA raih laba', $notification->data['headline']);
        $this->assertSame('https://example.test/a', $notification->data['url']);
        $this->assertNull($notification->data['threshold']);
        $this->assertSame(AlertStatus::Armed, $alert->fresh()->status);

        NewsItemTagged::dispatch(NewsItem::factory()->create(), [$this->stock->id]);
        $this->assertSame(2, $this->user->notifications()->count());
    }

    public function test_alt_4_news_alert_notifies_a_user_with_two_matching_alerts_only_once_and_skips_other_stocks(): void
    {
        $other = Stock::factory()->create();
        $this->alert(AlertType::News);
        Alert::factory()->for($this->user)->for($other)->ofType(AlertType::News)->create();
        $stranger = User::factory()->create();
        Alert::factory()->for($stranger)->for($other)->ofType(AlertType::News)->create();
        $disarmed = User::factory()->create();
        Alert::factory()->for($disarmed)->for($this->stock)->ofType(AlertType::News)->status(AlertStatus::Disarmed)->create();

        NewsItemTagged::dispatch(NewsItem::factory()->create(), [$this->stock->id, $other->id]);

        $this->assertSame(1, $this->user->notifications()->count());
        $this->assertSame(1, $stranger->notifications()->count());
        $this->assertSame(0, $disarmed->notifications()->count());
    }

    public function test_alt_2_alerts_are_checked_after_a_market_snapshot_refresh(): void
    {
        Cache::flush();
        Http::preventStrayRequests();
        Http::fake(['scanner.tradingview.com/*' => Http::response(['totalCount' => 1, 'data' => [
            ['s' => 'IDX:BBCA', 'd' => array_replace(array_fill(0, count(TradingViewScanner::COLUMNS), null), [0 => 'PT Bank Central Asia Tbk', 1 => 9500.0, 2 => 100.0])],
        ]])]);
        Alert::factory()->for($this->user)->for($this->stock)->ofType(AlertType::PriceAbove, 9400)->create();

        app(MarketSnapshotService::class)->ensureFresh();

        $this->assertSame(1, $this->user->notifications()->count());
    }

    public function test_alt_1_thresholds_are_validated_per_type(): void
    {
        $service = app(AlertService::class);
        $base = ['stock_id' => $this->stock->id];

        foreach ([
            [AlertType::PriceAbove, 0], [AlertType::PriceBelow, -5], [AlertType::PriceAbove, null],
            [AlertType::DailyMove, 0], [AlertType::DailyMove, 101],
            [AlertType::VolumeSpike, 0.5],
            [AlertType::ExDividendSoon, 0], [AlertType::ExDividendSoon, 91], [AlertType::ExDividendSoon, 2.5],
        ] as [$type, $threshold]) {
            try {
                $service->create($this->user, $base + ['type' => $type, 'threshold' => $threshold]);
                $this->fail("{$type->value} {$threshold} should be rejected");
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(0, Alert::count());

        foreach ([[AlertType::PriceAbove, 9500], [AlertType::DailyMove, 100], [AlertType::VolumeSpike, 1], [AlertType::ExDividendSoon, 90], [AlertType::News, 77]] as [$type, $threshold]) {
            $service->create($this->user, $base + ['type' => $type->value, 'threshold' => $threshold]);
        }

        $this->assertSame(5, Alert::count());
        $this->assertNull(Alert::where('type', 'news')->sole()->threshold);
    }

    public function test_alt_5_update_rearms_and_delete_removes(): void
    {
        $service = app(AlertService::class);
        $alert = $this->alert(AlertType::PriceAbove, 8000, ['status' => AlertStatus::Triggered]);

        $service->update($alert, ['threshold' => 9500]);

        $this->assertSame(AlertStatus::Armed, $alert->fresh()->status);
        $this->assertEquals(9500, $alert->fresh()->threshold);

        $service->delete($alert);
        $this->assertSame(0, Alert::count());
    }

    public function test_alt_3_deactivated_users_are_not_notified(): void
    {
        $this->user->forceFill(['deactivated_at' => now()])->save();
        $this->alert(AlertType::PriceAbove, 1);

        $this->assertSame(0, $this->evaluate());
    }
}
