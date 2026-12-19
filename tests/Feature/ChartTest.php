<?php

namespace Tests\Feature;

use App\Livewire\Compare;
use App\Models\Stock;
use App\Models\StockPrice;
use App\Support\PriceRange;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ChartTest extends TestCase
{
    use RefreshDatabase;

    public function test_cmp_3_normalised_performance_is_rebased_to_100(): void
    {
        $a = Stock::factory()->create(['ticker' => 'AAAA']);
        $b = Stock::factory()->create(['ticker' => 'BBBB']);

        $rows = [];
        foreach ([[$a, [100, 110, 150]], [$b, [200, 190, 100]]] as [$stock, $closes]) {
            foreach ($closes as $i => $close) {
                $rows[] = ['stock_id' => $stock->id, 'date' => CarbonImmutable::parse('2026-06-28')->addDays($i)->toDateString(), 'close' => $close];
            }
        }
        StockPrice::insert($rows);

        Livewire::withQueryParams(['symbols' => 'AAAA,BBBB'])
            ->test(Compare::class)
            ->assertViewHas('chart', function ($chart) {
                $payload = $chart['payload'];

                return $payload['mode'] === 'index'
                    && $payload['granularity'] === 'daily'
                    && array_key_exists('range', $payload) && $payload['range'] === null
                    && $payload['labels'] === ['2026-06-28', '2026-06-29', '2026-06-30']
                    && $payload['datasets'][0]['label'] === 'AAAA'
                    && $payload['datasets'][0]['data'] === [100.0, 110.0, 150.0]
                    && $payload['datasets'][1]['data'] === [100.0, 95.0, 50.0]
                    && $payload['datasets'][0]['color'] !== $payload['datasets'][1]['color'];
            });
    }

    public function test_compare_range_switch_and_invalid_range(): void
    {
        $a = Stock::factory()->create(['ticker' => 'AAAA']);
        $b = Stock::factory()->create(['ticker' => 'BBBB']);
        $end = CarbonImmutable::parse('2026-06-30');

        foreach ([$a, $b] as $stock) {
            StockPrice::insert(collect(range(0, 400))->map(fn ($i) => [
                'stock_id' => $stock->id, 'date' => $end->subDays($i)->toDateString(), 'close' => 1000 + $i,
            ])->all());
        }

        Livewire::withQueryParams(['symbols' => 'AAAA,BBBB'])
            ->test(Compare::class)
            ->assertViewHas('chart', fn ($c) => $c['active'] === '1Y' && count($c['payload']['labels']) === 366)
            ->call('setRange', '1M')
            ->assertViewHas('chart', fn ($c) => $c['active'] === '1M' && count($c['payload']['labels']) === 32)
            ->assertDispatched('chart-data')
            ->call('setRange', 'bogus')
            ->assertSet('range', '1M');
    }

    public function test_stock_without_history_is_listed_not_charted(): void
    {
        $a = Stock::factory()->create(['ticker' => 'AAAA']);
        Stock::factory()->create(['ticker' => 'BBBB']);
        StockPrice::insert([
            ['stock_id' => $a->id, 'date' => '2026-06-29', 'close' => 100],
            ['stock_id' => $a->id, 'date' => '2026-06-30', 'close' => 101],
        ]);

        Livewire::withQueryParams(['symbols' => 'AAAA,BBBB'])
            ->test(Compare::class)
            ->assertViewHas('chart', fn ($c) => count($c['payload']['datasets']) === 1 && $c['withoutHistory'] === ['BBBB'])
            ->assertSee('No price history for BBBB');
    }

    public function test_price_range_rules(): void
    {
        $latest = CarbonImmutable::parse('2026-06-30');

        $this->assertTrue(PriceRange::isValid('5Y'));
        $this->assertFalse(PriceRange::isValid('2Y'));
        $this->assertSame('2026-05-30', PriceRange::start('1M', $latest)->toDateString());
        $this->assertTrue(PriceRange::isAvailable('1Y', $latest->subYear()->addDays(10), $latest));
        $this->assertFalse(PriceRange::isAvailable('1Y', $latest->subYear()->addDays(11), $latest));
        $this->assertSame('6M', PriceRange::resolve('1Y', ['1M' => true, '3M' => true, '6M' => true, '1Y' => false, '5Y' => false]));
        $this->assertNull(PriceRange::resolve('1Y', array_fill_keys(array_keys(PriceRange::RANGES), false)));
    }
}
