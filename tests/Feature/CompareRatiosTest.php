<?php

namespace Tests\Feature;

use App\Livewire\Compare;
use App\Models\Stock;
use App\Models\StockPrice;
use App\Models\StockQuote;
use App\Models\User;
use App\Support\RatioCatalog;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CompareRatiosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    private function compare(string ...$tickers)
    {
        return Livewire::withQueryParams(['symbols' => implode(',', $tickers)])->test(Compare::class);
    }

    /** CMP-2 */
    public function test_cmp_2_every_ratio_has_a_row_grouped_like_the_stock_page(): void
    {
        Stock::factory()->withRatios()->create(['ticker' => 'AAAA']);
        Stock::factory()->withRatios()->create(['ticker' => 'BBBB']);

        $page = $this->compare('AAAA', 'BBBB');

        foreach (RatioCatalog::keys() as $key) {
            $page->assertSeeHtml('data-row="'.$key.'"');
        }
        $page->assertSee('Valuation')->assertSee('Financial health')->assertSee('EV/EBITDA')->assertSee('Net Income CAGR (3Y)');
    }

    /** CMP-2 */
    public function test_cmp_2_lowest_is_best_for_pe_pbv_ps_ev_ebitda_and_der_and_highest_for_the_rest(): void
    {
        Stock::factory()->withRatios(['pe' => 10, 'pbv' => 1.0, 'ps' => 2.0, 'ev_ebitda' => 6, 'der' => 0.4, 'roe' => 12, 'dividend_yield' => 5, 'net_margin' => 20, 'current_ratio' => 1.2])
            ->create(['ticker' => 'AAAA', 'industry' => 'Coal']);
        Stock::factory()->withRatios(['pe' => 20, 'pbv' => 3.0, 'ps' => 1.0, 'ev_ebitda' => 9, 'der' => 1.4, 'roe' => 25, 'dividend_yield' => 2, 'net_margin' => 10, 'current_ratio' => 2.2])
            ->create(['ticker' => 'BBBB', 'industry' => 'Coal']);

        $this->compare('AAAA', 'BBBB')->assertViewHas('best', fn ($best) => $best['pe'] === ['AAAA']
            && $best['pbv'] === ['AAAA'] && $best['ps'] === ['BBBB'] && $best['ev_ebitda'] === ['AAAA'] && $best['der'] === ['AAAA']
            && $best['roe'] === ['BBBB'] && $best['dividend_yield'] === ['AAAA'] && $best['net_margin'] === ['AAAA'] && $best['current_ratio'] === ['BBBB']);
    }

    /** CMP-2 */
    public function test_cmp_2_missing_values_are_ignored_and_ties_or_all_missing_rows_have_no_best(): void
    {
        Stock::factory()->withRatios(['roe' => 15, 'roa' => 5, 'beta' => null, 'pe' => null])->create(['ticker' => 'AAAA']);
        Stock::factory()->withRatios(['roe' => 15, 'roa' => null, 'beta' => null, 'pe' => 8])->create(['ticker' => 'BBBB']);
        Stock::factory()->withRatios(['roe' => 9, 'roa' => 3, 'beta' => null, 'pe' => null])->create(['ticker' => 'CCCC']);

        $this->compare('AAAA', 'BBBB', 'CCCC')->assertViewHas('best', fn ($best) => $best['roe'] === ['AAAA', 'BBBB']
            && $best['roa'] === ['AAAA']
            && $best['beta'] === []
            && $best['pe'] === []);   // only one stock has a P/E

        Stock::factory()->withRatios(['gross_margin' => 40])->create(['ticker' => 'DDDD']);
        Stock::factory()->withRatios(['gross_margin' => 40])->create(['ticker' => 'EEEE']);
        $this->compare('DDDD', 'EEEE')->assertViewHas('best', fn ($best) => $best['gross_margin'] === []);
    }

    /** CMP-2, STK-4 */
    public function test_cmp_2_stk_4_bank_only_ratios_show_na_for_banks_and_never_win(): void
    {
        Stock::factory()->withRatios(['der' => 0.1])->create(['ticker' => 'BANK', 'industry' => 'Banks - Regional']);
        Stock::factory()->withRatios(['der' => 0.9])->create(['ticker' => 'COAL', 'industry' => 'Coal']);
        Stock::factory()->withRatios(['der' => 1.9])->create(['ticker' => 'GOLD', 'industry' => 'Gold']);

        $this->compare('BANK', 'COAL', 'GOLD')
            ->assertSee('N/A for banks')
            ->assertViewHas('best', fn ($best) => $best['der'] === ['COAL']);
    }

    /** CMP-2 */
    public function test_cmp_2_non_positive_multiples_are_never_best_and_quote_rows_have_no_best(): void
    {
        Stock::factory()->withRatios(['pe' => -4])->create(['ticker' => 'AAAA']);
        Stock::factory()->withRatios(['pe' => 12])->create(['ticker' => 'BBBB']);
        Stock::factory()->withRatios(['pe' => 18])->create(['ticker' => 'CCCC']);
        foreach (['AAAA', 'BBBB', 'CCCC'] as $i => $ticker) {
            StockQuote::factory()->create(['stock_id' => Stock::firstWhere('ticker', $ticker)->id, 'volume' => 1000 * ($i + 1)]);
        }

        $this->compare('AAAA', 'BBBB', 'CCCC')->assertViewHas('best', fn ($best) => $best['pe'] === ['BBBB'] && $best['volume'] === [])
            ->assertSee('1,000')->assertSee('3,000');
    }

    /** CMP-2 */
    public function test_cmp_2_the_best_cells_are_highlighted_in_the_table(): void
    {
        Stock::factory()->withRatios(['roe' => 30])->create(['ticker' => 'AAAA']);
        Stock::factory()->withRatios(['roe' => 10])->create(['ticker' => 'BBBB']);

        $html = $this->compare('AAAA', 'BBBB')->html();

        $this->assertMatchesRegularExpression('/td-roe-AAAA" class="[^"]*bg-accent\/10 font-semibold/', $html);
        $this->assertDoesNotMatchRegularExpression('/td-roe-BBBB" class="[^"]*bg-accent/', $html);
    }

    /** CMP-3 */
    public function test_cmp_3_the_chart_is_rebased_to_100_at_the_start_of_the_range(): void
    {
        $a = Stock::factory()->create(['ticker' => 'AAAA']);
        $b = Stock::factory()->create(['ticker' => 'BBBB']);
        $latest = CarbonImmutable::parse('2026-12-14');
        $first = $latest->subMonths(13);

        foreach ([[$a, 1000, 1500], [$b, 200, 150]] as [$stock, $start, $end]) {
            StockPrice::factory()->create(['stock_id' => $stock->id, 'date' => $first->toDateString(), 'close' => $start]);
            StockPrice::factory()->create(['stock_id' => $stock->id, 'date' => $latest->subMonths(11)->toDateString(), 'close' => $start]);
            StockPrice::factory()->create(['stock_id' => $stock->id, 'date' => $latest->toDateString(), 'close' => $end]);
        }

        $this->compare('AAAA', 'BBBB')
            ->assertViewHas('chart', function (array $chart): bool {
                $payload = $chart['payload'];
                $series = collect($payload['datasets'])->keyBy('label')->map(fn (array $dataset) => $dataset['data'])->all();

                return $payload['mode'] === 'index'
                    && $chart['active'] === '1Y'
                    && $series['AAAA'][0] === 100.0 && end($series['AAAA']) === 150.0
                    && $series['BBBB'][0] === 100.0 && end($series['BBBB']) === 75.0;
            })
            ->assertSee('100 = first close in range');
    }

    /** CMP-3 */
    public function test_cmp_3_the_range_toggle_rebases_again(): void
    {
        $a = Stock::factory()->create(['ticker' => 'AAAA']);
        $b = Stock::factory()->create(['ticker' => 'BBBB']);
        $latest = CarbonImmutable::parse('2026-12-14');

        foreach ([$a, $b] as $stock) {
            foreach ([13, 6, 1, 0] as $monthsAgo) {
                StockPrice::factory()->create(['stock_id' => $stock->id, 'date' => $latest->subMonths($monthsAgo)->toDateString(), 'close' => 100 + (13 - $monthsAgo) * 10]);
            }
        }

        $c = $this->compare('AAAA', 'BBBB')->call('setRange', '1M')->assertSet('range', '1M');

        $c->assertViewHas('chart', function (array $chart): bool {
            $first = collect($chart['payload']['datasets'])->first();

            return $chart['active'] === '1M' && $first['data'][0] === 100.0 && $first['data'][1] > 100.0;
        });
    }
}
