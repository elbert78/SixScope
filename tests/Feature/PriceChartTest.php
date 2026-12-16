<?php

namespace Tests\Feature;

use App\Livewire\PriceChart;
use App\Livewire\StockShow;
use App\Models\IndexPrice;
use App\Models\MarketIndex;
use App\Models\Stock;
use App\Models\StockPrice;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\Support\FakesMarketData;
use Tests\TestCase;

class PriceChartTest extends TestCase
{
    use FakesMarketData, RefreshDatabase;

    /** @var array<string, array<string, float>> Yahoo symbol => WIB time => price, answered as 5-minute bars */
    private array $bars = [];

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        config(['stockdata.live_refresh' => true, 'stockdata.yahoo.throttle_ms' => 0]);
        $this->fakeYahooCharts();
    }

    /** Tuesday 2026-12-15, 10:30 WIB: a Session is open. */
    private function duringSession(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-15 10:30:00', 'Asia/Jakarta'));
    }

    /** Tuesday 2026-12-15, 17:00 WIB: the Session is over. */
    private function afterSession(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-15 17:00:00', 'Asia/Jakarta'));
    }

    /** A WIB wall-clock time as the UTC moment the app stores. */
    private function wib(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse($time, 'Asia/Jakarta')->utc();
    }

    /**
     * Makes Yahoo answer the 5-minute request of the subject with one bar per time.
     *
     * @param  list<string>  $times  `Y-m-d H:i` in WIB
     */
    private function points(Stock|MarketIndex $subject, array $times, float $start = 9000): void
    {
        $symbol = $subject instanceof Stock ? $subject->ticker.'.JK' : $subject->symbol;

        foreach ($times as $i => $time) {
            $this->bars[$symbol][$time] = $start + $i * 10;
        }

        $this->fakeYahooCharts($this->bars);
    }

    private function dailyCloses(Stock $stock, int $days, string $end = '2026-12-14'): void
    {
        $last = CarbonImmutable::parse($end);

        StockPrice::insert(collect(range(0, $days))->map(fn ($i) => [
            'stock_id' => $stock->id, 'date' => $last->subDays($i)->toDateString(), 'close' => 1000 + $i,
        ])->all());
    }

    private function chart(Stock|MarketIndex $subject, ?string $range = null): array
    {
        $component = Livewire::test(PriceChart::class, ['subject' => $subject]);

        if ($range !== null) {
            $component->call('setRange', $range);
        }

        return $component->viewData('chart');
    }

    /** CHART-1 */
    public function test_chart_1_default_range_is_1d_during_a_session_and_1m_otherwise(): void
    {
        $stock = Stock::factory()->create();

        $this->duringSession();
        Livewire::test(PriceChart::class, ['subject' => $stock])->assertSet('range', '1D');

        $this->afterSession();
        Livewire::test(PriceChart::class, ['subject' => $stock])->assertSet('range', '1M');

        // A weekend is never a Session.
        $this->travelTo(CarbonImmutable::parse('2026-12-19 10:30:00', 'Asia/Jakarta'));
        Livewire::test(PriceChart::class, ['subject' => $stock])->assertSet('range', '1M');
    }

    /** CHART-1 */
    public function test_chart_1_offers_the_seven_ranges_in_order(): void
    {
        $this->afterSession();
        $stock = Stock::factory()->create();

        $this->assertSame(['1D', '1W', '1M', '3M', '6M', '1Y', '5Y'], array_keys($this->chart($stock)['availability']));
    }

    /** CHART-2 */
    public function test_chart_2_one_day_draws_todays_intraday_bars_only(): void
    {
        $this->duringSession();
        $stock = Stock::factory()->create();
        $this->points($stock, ['2026-12-14 15:00', '2026-12-15 09:00', '2026-12-15 09:15', '2026-12-15 10:15']);

        $chart = $this->chart($stock);

        $this->assertSame('1D', $chart['active']);
        $this->assertSame('intraday', $chart['payload']['granularity']);
        $this->assertSame(
            ['2026-12-15T09:00:00+07:00', '2026-12-15T09:15:00+07:00', '2026-12-15T10:15:00+07:00'],
            $chart['payload']['labels'],
        );
        $this->assertSame([9010.0, 9020.0, 9030.0], $chart['payload']['datasets'][0]['data']);
    }

    /** CHART-2 */
    public function test_chart_2_one_day_falls_back_to_the_latest_trading_day_that_has_bars(): void
    {
        // Wednesday morning before the open: today has no points, Tuesday does.
        $this->travelTo(CarbonImmutable::parse('2026-12-16 08:00:00', 'Asia/Jakarta'));
        $stock = Stock::factory()->create();
        $this->points($stock, ['2026-12-14 15:00', '2026-12-15 09:00', '2026-12-15 15:45']);

        $chart = $this->chart($stock, '1D');

        $this->assertSame('1D', $chart['active']);
        $this->assertSame(['2026-12-15T09:00:00+07:00', '2026-12-15T15:45:00+07:00'], $chart['payload']['labels']);
    }

    /** CHART-2 */
    public function test_chart_2_one_week_covers_the_last_five_trading_days_of_intraday_bars(): void
    {
        $this->afterSession();
        $stock = Stock::factory()->create();
        // Trading Days: Tue 8, Wed 9, Thu 10, Fri 11, Mon 14, Tue 15. The 8th is outside the last five.
        $this->points($stock, [
            '2026-12-08 10:00', '2026-12-09 10:00', '2026-12-10 10:00', '2026-12-11 10:00', '2026-12-14 10:00', '2026-12-15 10:00',
        ]);

        $chart = $this->chart($stock, '1W');

        $this->assertSame('1W', $chart['active']);
        $this->assertCount(5, $chart['payload']['labels']);
        $this->assertSame('2026-12-09T10:00:00+07:00', $chart['payload']['labels'][0]);
        $this->assertSame('2026-12-15T10:00:00+07:00', $chart['payload']['labels'][4]);
    }

    /** CHART-2 */
    public function test_chart_2_longer_ranges_use_daily_closes(): void
    {
        $this->afterSession();
        $stock = Stock::factory()->create();
        $this->dailyCloses($stock, 400);

        $chart = $this->chart($stock, '1M');

        $this->assertSame('1M', $chart['active']);
        $this->assertSame('daily', $chart['payload']['granularity']);
        $this->assertCount(31, $chart['payload']['labels']);
        $this->assertSame('2026-12-14', end($chart['payload']['labels']));

        $this->assertSame('1Y', $this->chart($stock, '1Y')['active']);
        $this->assertTrue($this->chart($stock)['availability']['1Y']);
        $this->assertFalse($this->chart($stock)['availability']['5Y']);
    }

    /** CHART-2 */
    public function test_chart_2_index_charts_use_index_prices_and_index_bars(): void
    {
        $this->duringSession();
        $index = MarketIndex::factory()->create(['symbol' => '^JKSE', 'name' => 'IHSG', 'value' => 7000, 'previous_close' => 6900]);
        IndexPrice::factory()->create(['market_index_id' => $index->id, 'date' => '2026-12-14', 'close' => 6900]);
        $this->points($index, ['2026-12-15 09:00', '2026-12-15 10:00'], 6950);

        $chart = $this->chart($index);

        $this->assertSame('1D', $chart['active']);
        $this->assertSame([6950.0, 6960.0], $chart['payload']['datasets'][0]['data']);
        $this->assertSame('IHSG', $chart['payload']['datasets'][0]['label']);
    }

    /** CHART-3 */
    public function test_chart_3_shows_the_as_of_time_of_the_last_point(): void
    {
        $this->duringSession();
        $stock = Stock::factory()->create();
        $this->points($stock, ['2026-12-15 09:00', '2026-12-15 10:15']);

        $component = Livewire::test(PriceChart::class, ['subject' => $stock]);

        $this->assertTrue($component->viewData('chart')['asOf']->equalTo($this->wib('2026-12-15 10:15')));
        $component->assertSee('As of 10:15 WIB · delayed');
    }

    /** CHART-3 */
    public function test_chart_3_one_day_draws_the_previous_close_as_a_dashed_reference_dataset(): void
    {
        $this->duringSession();
        $stock = Stock::factory()->create(['previous_close' => 9750, 'as_of' => now()]);
        $this->points($stock, ['2026-12-15 09:00', '2026-12-15 10:00']);

        $chart = $this->chart($stock);

        $this->assertSame(9750.0, $chart['previousClose']);
        $this->assertCount(2, $chart['payload']['datasets']);
        $this->assertTrue($chart['payload']['datasets'][1]['reference']);
        $this->assertSame([9750.0, 9750.0], $chart['payload']['datasets'][1]['data']);
        // 9000 first point is below the previous close, the last point 9010.
        $this->assertEqualsWithDelta((9010 - 9750) / 9750 * 100, $chart['change'], 0.001);
    }

    /** CHART-3 */
    public function test_chart_3_previous_close_of_an_earlier_day_comes_from_the_daily_close_before_it(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-16 08:00:00', 'Asia/Jakarta'));
        $stock = Stock::factory()->create(['previous_close' => 9750, 'as_of' => $this->wib('2026-12-15 15:50')]);
        StockPrice::insert([
            ['stock_id' => $stock->id, 'date' => '2026-12-14', 'close' => 9600],
            ['stock_id' => $stock->id, 'date' => '2026-12-15', 'close' => 9800],
        ]);
        $this->points($stock, ['2026-12-15 09:00', '2026-12-15 15:00']);

        // The stock's Quote is from the 15th, so its own previous close (9750) is used.
        $this->assertSame(9750.0, $this->chart($stock, '1D')['previousClose']);

        // An older day uses the last daily close before it.
        $stock->update(['as_of' => $this->wib('2026-12-16 08:00')]);
        $this->assertSame(9600.0, $this->chart($stock->fresh(), '1D')['previousClose']);
    }

    /** CHART-3 */
    public function test_chart_3_other_ranges_have_no_previous_close_line(): void
    {
        $this->afterSession();
        $stock = Stock::factory()->create();
        $this->dailyCloses($stock, 60);

        $chart = $this->chart($stock, '1M');

        $this->assertNull($chart['previousClose']);
        $this->assertCount(1, $chart['payload']['datasets']);
    }

    /** CHART-4 */
    public function test_chart_4_ranges_without_data_are_disabled(): void
    {
        $this->afterSession();
        $stock = Stock::factory()->create();
        $this->dailyCloses($stock, 120); // about four months, no intraday bars

        $chart = $this->chart($stock);

        $this->assertSame(
            ['1D' => false, '1W' => false, '1M' => true, '3M' => true, '6M' => false, '1Y' => false, '5Y' => false],
            $chart['availability'],
        );
        Livewire::test(PriceChart::class, ['subject' => $stock])->assertSeeHtml('disabled');
    }

    /** CHART-4 */
    public function test_chart_4_one_week_needs_at_least_two_bars(): void
    {
        $this->duringSession();
        $stock = Stock::factory()->create();
        $this->points($stock, ['2026-12-15 09:00']);

        $availability = $this->chart($stock)['availability'];

        $this->assertTrue($availability['1D']);
        $this->assertFalse($availability['1W']);
    }

    /** CHART-1, CHART-4 */
    public function test_chart_4_an_unavailable_range_falls_back_to_the_longest_available_one(): void
    {
        $this->afterSession();
        $stock = Stock::factory()->create();
        $this->dailyCloses($stock, 120);

        $this->assertSame('3M', $this->chart($stock, '1Y')['active']);
    }

    /** CHART-1 */
    public function test_chart_1_a_session_default_without_bars_falls_back_to_daily_data(): void
    {
        $this->duringSession();
        $stock = Stock::factory()->create();
        $this->dailyCloses($stock, 60);

        $this->assertSame('1M', $this->chart($stock)['active']);
    }

    public function test_an_invalid_range_is_rejected(): void
    {
        $this->afterSession();
        $stock = Stock::factory()->create();
        $this->dailyCloses($stock, 60);

        Livewire::test(PriceChart::class, ['subject' => $stock])
            ->call('setRange', '10Y')
            ->assertSet('range', '1M')
            ->assertNotDispatched('chart-data');
    }

    public function test_switching_range_dispatches_the_new_payload_for_this_component_only(): void
    {
        $this->afterSession();
        $stock = Stock::factory()->create();
        $this->dailyCloses($stock, 400);

        $component = Livewire::test(PriceChart::class, ['subject' => $stock])->call('setRange', '1Y');

        $component->assertDispatched('chart-data', fn (string $event, array $params) => $params['id'] === $component->id() && count($params['chart']['labels']) === 366);
    }

    public function test_chart_without_any_data_shows_an_empty_state(): void
    {
        $this->afterSession();

        Livewire::test(PriceChart::class, ['subject' => Stock::factory()->create()])
            ->assertSee('Price history is not available yet.')
            ->assertViewHas('chart', fn ($chart) => $chart['hasData'] === false);
    }

    /** STK-2 */
    public function test_stk_2_the_stock_page_embeds_the_price_chart_above_the_stats_and_description(): void
    {
        $this->afterSession();
        $stock = Stock::factory()->create(['ticker' => 'BBCA']);
        $this->dailyCloses($stock, 60);

        $html = $this->actingAs(User::factory()->create())->get(route('stocks.show', $stock))->assertOk()->getContent();

        $this->assertLessThan(strpos($html, 'data-price-chart') + 1, strpos($html, 'Overview'));
        $this->assertLessThan(strpos($html, 'Key stats'), strpos($html, 'data-price-chart'));
        $this->assertLessThan(strpos($html, 'About the company'), strpos($html, 'Key stats'));
    }

    /** STK-2 */
    public function test_stk_2_stock_show_has_no_chart_state_of_its_own(): void
    {
        $this->assertFalse(property_exists(StockShow::class, 'range'));
    }

    /**
     * @param  list<array{string, ?float, ?float, ?float, float}>  $rows  date, open, high, low, close
     */
    private function ohlc(Stock|MarketIndex $subject, array $rows): void
    {
        $model = $subject instanceof Stock ? StockPrice::class : IndexPrice::class;
        $key = $subject instanceof Stock ? 'stock_id' : 'market_index_id';

        $model::insert(array_map(fn (array $row) => [
            $key => $subject->id, 'date' => $row[0], 'open' => $row[1], 'high' => $row[2], 'low' => $row[3], 'close' => $row[4],
        ], $rows));
    }

    /** CHART-2 */
    public function test_chart_2_one_month_draws_daily_candles_with_open_high_low_close(): void
    {
        $this->afterSession();
        $stock = Stock::factory()->create();
        $this->ohlc($stock, [
            ['2026-12-10', 100, 110, 95, 105],
            ['2026-12-11', 105, 108, 90, 92],
        ]);

        $chart = $this->chart($stock, '1M');

        $this->assertSame('candlestick', $chart['payload']['type']);
        $this->assertSame(['2026-12-10', '2026-12-11'], $chart['payload']['labels']);
        $this->assertSame([105.0, 92.0], $chart['payload']['datasets'][0]['data']);
        $this->assertSame([
            ['date' => '2026-12-10', 'open' => 100.0, 'high' => 110.0, 'low' => 95.0, 'close' => 105.0],
            ['date' => '2026-12-11', 'open' => 105.0, 'high' => 108.0, 'low' => 90.0, 'close' => 92.0],
        ], $chart['payload']['candles']);
        $this->assertTrue($chart['hasData']);
        $this->assertEqualsWithDelta(-12.38, $chart['change'], 0.01);
    }

    /** CHART-2 */
    public function test_chart_2_five_years_aggregates_candles_by_week(): void
    {
        $this->afterSession();
        $stock = Stock::factory()->create();
        $this->ohlc($stock, [
            ['2021-12-08', 1, 1, 1, 1],
            ['2026-12-01', 50, 52, 49, 51],
            ['2026-12-02', 51, 60, 50, 58],
            ['2026-12-03', 58, 59, 45, 46],
            ['2026-12-04', 46, 48, 44, 47],
            ['2026-12-08', 47, 70, 40, 65],
        ]);

        $chart = $this->chart($stock, '5Y');

        $this->assertSame('5Y', $chart['active']);
        $this->assertSame('candlestick', $chart['payload']['type']);
        $this->assertSame([
            ['date' => '2021-12-08', 'open' => 1.0, 'high' => 1.0, 'low' => 1.0, 'close' => 1.0],
            ['date' => '2026-12-01', 'open' => 50.0, 'high' => 60.0, 'low' => 44.0, 'close' => 47.0],
            ['date' => '2026-12-08', 'open' => 47.0, 'high' => 70.0, 'low' => 40.0, 'close' => 65.0],
        ], $chart['payload']['candles']);
        $this->assertSame(['2021-12-08', '2026-12-01', '2026-12-08'], $chart['payload']['labels']);
    }

    /** CHART-2 */
    public function test_chart_2_missing_open_high_or_low_falls_back_to_the_close(): void
    {
        $this->afterSession();
        $stock = Stock::factory()->create();
        $this->ohlc($stock, [
            ['2026-12-10', null, null, null, 100],
            ['2026-12-11', null, 120, null, 110],
        ]);

        $candles = $this->chart($stock, '1M')['payload']['candles'];

        $this->assertSame(['date' => '2026-12-10', 'open' => 100.0, 'high' => 100.0, 'low' => 100.0, 'close' => 100.0], $candles[0]);
        $this->assertSame(['date' => '2026-12-11', 'open' => 110.0, 'high' => 120.0, 'low' => 110.0, 'close' => 110.0], $candles[1]);
    }

    /** CHART-2 */
    public function test_chart_2_intraday_ranges_stay_line_charts(): void
    {
        $this->duringSession();
        $stock = Stock::factory()->create();
        $this->points($stock, ['2026-12-14 10:00', '2026-12-15 10:00', '2026-12-15 10:15']);
        $this->dailyCloses($stock, 30);

        foreach (['1D', '1W'] as $range) {
            $payload = $this->chart($stock, $range)['payload'];

            $this->assertSame('line', $payload['type']);
            $this->assertSame([], $payload['candles']);
        }
    }

    /** CHART-2 */
    public function test_chart_2_index_charts_also_draw_candles_in_points(): void
    {
        $this->afterSession();
        $index = MarketIndex::factory()->create();
        $this->ohlc($index, [
            ['2026-12-10', 7000, 7100, 6950, 7050],
            ['2026-12-11', 7050, 7200, 7000, 7150],
        ]);

        $payload = $this->chart($index, '1M')['payload'];

        $this->assertSame('candlestick', $payload['type']);
        $this->assertSame('points', $payload['unit']);
        $this->assertSame(7100.0, $payload['candles'][0]['high']);
    }
}
