<?php

namespace Tests\Feature;

use App\Livewire\Compare;
use App\Livewire\GlobalSearch;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * DATA-2: Inactive stocks are kept but hidden from every list and picker.
 */
class ActiveOnlyTest extends TestCase
{
    use RefreshDatabase;

    public function test_data_2_global_search_skips_inactive_stocks(): void
    {
        Stock::factory()->create(['ticker' => 'LIVE']);
        Stock::factory()->inactive()->create(['ticker' => 'LIVX']);

        Livewire::test(GlobalSearch::class)->set('query', 'LIV')
            ->assertSee('LIVE')
            ->assertDontSee('LIVX');
    }

    public function test_data_2_the_compare_picker_skips_inactive_stocks(): void
    {
        Stock::factory()->create(['ticker' => 'LIVE']);
        Stock::factory()->inactive()->create(['ticker' => 'LIVX']);

        Livewire::actingAs(User::factory()->create())->test(Compare::class)->set('search', 'LIV')
            ->assertSee('LIVE')
            ->assertDontSee('LIVX');
    }

    public function test_data_2_compare_cannot_add_or_load_an_inactive_stock(): void
    {
        Stock::factory()->create(['ticker' => 'LIVE']);
        Stock::factory()->inactive()->create(['ticker' => 'LIVX']);

        Livewire::actingAs(User::factory()->create())->test(Compare::class)->call('add', 'LIVX')->assertSet('symbols', '');

        Livewire::actingAs(User::factory()->create())->withQueryParams(['symbols' => 'LIVE,LIVX'])->test(Compare::class)
            ->assertSet('symbols', 'LIVE')
            ->assertSet('ignored', ['LIVX']);
    }

    public function test_data_2_an_inactive_stock_page_still_renders(): void
    {
        $stock = Stock::factory()->inactive()->create(['ticker' => 'GONE']);

        $this->withoutVite()->actingAs(User::factory()->create())->get(route('stocks.show', $stock))->assertOk()->assertSee('GONE');
    }
}
