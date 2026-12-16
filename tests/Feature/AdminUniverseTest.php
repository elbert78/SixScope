<?php

namespace Tests\Feature;

use App\Livewire\Admin\Universe;
use App\Models\Stock;
use App\Models\User;
use App\Services\MarketData\MarketSnapshotService;
use App\Services\StockData\StockDataUnavailableException;
use App\Services\StockData\UnknownTickerException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Mockery\MockInterface;
use Tests\Support\FakesMarketData;
use Tests\TestCase;

class AdminUniverseTest extends TestCase
{
    use FakesMarketData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpMarketData();
    }

    /** ADM-2 */
    public function test_adm_2_members_and_guests_cannot_open_the_page(): void
    {
        $this->get(route('admin.universe'))->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get(route('admin.universe'))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.universe'))->assertOk();
    }

    /** ADM-2 */
    public function test_adm_2_an_admin_adds_a_ticker_that_tradingview_knows(): void
    {
        $this->fakeTradingView([$this->scannerRow('BBRI', ['close' => 4000])]);
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)->test(Universe::class)
            ->set('ticker', 'bbri.jk')
            ->call('add')
            ->assertHasNoErrors()
            ->assertSet('ticker', '')
            ->assertSee('BBRI was added to the Universe.')
            ->assertSeeInOrder(['Tickers added by an Admin', 'BBRI', $admin->name]);

        $stock = Stock::where('ticker', 'BBRI')->firstOrFail();
        $this->assertSame($admin->id, $stock->added_by);
        $this->assertTrue($stock->is_active);
    }

    /** ADM-2 */
    public function test_adm_2_an_unknown_ticker_shows_a_validation_error_and_adds_nothing(): void
    {
        $this->fakeTradingView([$this->scannerRow('BBRI')]);

        Livewire::actingAs(User::factory()->admin()->create())->test(Universe::class)
            ->set('ticker', 'NOPE')
            ->call('add')
            ->assertHasErrors(['ticker'])
            ->assertSee('TradingView does not know NOPE, so it was not added.')
            ->assertSet('ticker', 'NOPE');

        $this->assertSame(0, Stock::count());
    }

    /** ADM-2 */
    public function test_adm_2_a_provider_failure_shows_a_distinct_try_later_error(): void
    {
        $this->fakeTradingViewFailing(503);

        Livewire::actingAs(User::factory()->admin()->create())->test(Universe::class)
            ->set('ticker', 'BBCA')
            ->call('add')
            ->assertHasNoErrors()
            ->assertSee('The data provider is unavailable. Try again later.')
            ->assertDontSee('does not know');
    }

    /** ADM-2 */
    public function test_adm_2_the_two_failures_map_from_the_service_exceptions(): void
    {
        $this->mock(MarketSnapshotService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('addTicker')->once()->andThrow(new UnknownTickerException('x'));
            $mock->shouldReceive('addTicker')->once()->andThrow(new StockDataUnavailableException('x'));
        });

        Livewire::actingAs(User::factory()->admin()->create())->test(Universe::class)
            ->set('ticker', 'AAAA')->call('add')->assertHasErrors('ticker')
            ->set('ticker', 'AAAA')->call('add')->assertHasNoErrors()->assertSet('error', 'The data provider is unavailable. Try again later.');
    }

    /** ADM-2 */
    public function test_adm_2_the_ticker_is_required(): void
    {
        Livewire::actingAs(User::factory()->admin()->create())->test(Universe::class)
            ->set('ticker', '')->call('add')->assertHasErrors(['ticker' => 'required']);
    }

    /** ADM-2 */
    public function test_adm_2_lists_admin_added_tickers_and_inactive_stocks(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Ada Admin']);
        Stock::factory()->addedBy($admin)->create(['ticker' => 'ADDD']);
        Stock::factory()->inactive()->create(['ticker' => 'GONE']);
        Stock::factory()->create(['ticker' => 'PLAIN']);

        Livewire::actingAs($admin)->test(Universe::class)
            ->assertViewHas('added', fn ($added) => $added->pluck('ticker')->all() === ['ADDD'])
            ->assertViewHas('inactive', fn ($inactive) => $inactive->pluck('ticker')->all() === ['GONE'])
            ->assertSee('ADDD')
            ->assertSee('GONE')
            ->assertSee('Ada Admin')
            ->assertDontSee('PLAIN');
    }

    /** ADM-2 */
    public function test_adm_2_the_lists_show_a_message_when_empty(): void
    {
        Livewire::actingAs(User::factory()->admin()->create())->test(Universe::class)
            ->assertSee('No tickers were added by an Admin yet.')
            ->assertSee('No Inactive stocks.');
    }

    /** ADM-1..3 */
    public function test_admin_pages_share_a_tab_navigation(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        foreach (['admin.users', 'admin.universe', 'admin.sync'] as $route) {
            $this->get(route($route))->assertOk()
                ->assertSeeHtml('data-admin-tabs')
                ->assertSee(route('admin.users'), false)
                ->assertSee(route('admin.universe'), false)
                ->assertSee(route('admin.sync'), false);
        }
    }
}
