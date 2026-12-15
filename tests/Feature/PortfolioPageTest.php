<?php

namespace Tests\Feature;

use App\Enums\DividendStatus;
use App\Livewire\Portfolio as PortfolioPage;
use App\Models\Portfolio;
use App\Models\PortfolioDividend;
use App\Models\Stock;
use App\Models\StockPrice;
use App\Models\StockQuote;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PortfolioPageTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Stock $bbca;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo(CarbonImmutable::parse('2026-12-15 16:45:00', 'Asia/Jakarta'));
        $this->user = User::factory()->create();
        $this->bbca = Stock::factory()->create(['ticker' => 'BBCA', 'name' => 'Bank Central Asia']);
    }

    private function portfolio(?User $owner = null): Portfolio
    {
        return Portfolio::factory()->create(['user_id' => ($owner ?? $this->user)->id, 'name' => 'Main']);
    }

    /** PF-1 */
    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/portfolio')->assertRedirect('/login');
    }

    /** PF-1 */
    public function test_it_renders_the_empty_state_for_a_user_without_portfolios(): void
    {
        $this->actingAs($this->user)->get(route('portfolio'))
            ->assertOk()->assertSee('data-empty', false)->assertSee('New portfolio');
    }

    /** PF-1 */
    public function test_a_user_creates_a_portfolio_with_default_fees(): void
    {
        Livewire::actingAs($this->user)->test(PortfolioPage::class)
            ->call('startCreatePortfolio')
            ->assertSet('portfolio.buy_fee_pct', '0.15')
            ->assertSet('portfolio.sell_fee_pct', '0.25')
            ->assertSet('portfolio.dividend_tax_pct', '10')
            ->set('portfolio.name', 'Growth')
            ->call('savePortfolio')
            ->assertHasNoErrors()
            ->assertSet('portfolioForm', null);

        $created = $this->user->portfolios()->firstOrFail();
        $this->assertSame('Growth', $created->name);
    }

    /** PF-1 */
    public function test_a_portfolio_needs_a_name_and_valid_fees(): void
    {
        Livewire::actingAs($this->user)->test(PortfolioPage::class)
            ->call('startCreatePortfolio')
            ->set('portfolio.name', '')
            ->set('portfolio.buy_fee_pct', '150')
            ->call('savePortfolio')
            ->assertHasErrors(['portfolio.name', 'portfolio.buy_fee_pct']);
    }

    /** PF-1 */
    public function test_a_user_renames_a_portfolio_and_changes_its_fees(): void
    {
        $portfolio = $this->portfolio();

        Livewire::actingAs($this->user)->test(PortfolioPage::class)
            ->call('startEditPortfolio')
            ->assertSet('portfolio.name', 'Main')
            ->assertSet('portfolio.buy_fee_pct', '0.15')
            ->set('portfolio.name', 'Renamed')
            ->set('portfolio.buy_fee_pct', '0.2')
            ->call('savePortfolio')
            ->assertHasNoErrors();

        $portfolio->refresh();
        $this->assertSame('Renamed', $portfolio->name);
        $this->assertSame('0.2000', (string) $portfolio->buy_fee_pct);
    }

    /** PF-1 */
    public function test_selecting_another_portfolio_switches_the_page(): void
    {
        $first = $this->portfolio();
        $second = Portfolio::factory()->create(['user_id' => $this->user->id, 'name' => 'Zeta']);
        Transaction::factory()->create(['portfolio_id' => $second->id, 'stock_id' => $this->bbca->id, 'traded_on' => '2026-12-01']);

        Livewire::actingAs($this->user)->test(PortfolioPage::class)
            ->assertSet('portfolioId', null)
            ->assertDontSee('data-holding="BBCA"', false)
            ->call('selectPortfolio', $second->id)
            ->assertSet('portfolioId', $second->id)
            ->assertSee('data-holding="BBCA"', false);

        $this->assertNotSame($first->id, $second->id);
    }

    /** PF-2 */
    public function test_a_user_adds_a_buy_with_a_ticker_search(): void
    {
        $portfolio = $this->portfolio();

        Livewire::actingAs($this->user)->test(PortfolioPage::class)
            ->call('startTransaction')
            ->assertSet('transaction.traded_on', '2026-12-15')
            ->set('stockQuery', 'BBC')
            ->assertSee('Bank Central Asia')
            ->call('pickStock', $this->bbca->id)
            ->assertSet('stockId', $this->bbca->id)
            ->set('transaction.lots', '10')
            ->set('transaction.price', '9000')
            ->set('transaction.traded_on', '2026-12-10')
            ->call('saveTransaction')
            ->assertHasNoErrors()
            ->assertSet('transactionFormOpen', false);

        $transaction = $portfolio->transactions()->firstOrFail();
        $this->assertSame($this->bbca->id, $transaction->stock_id);
        $this->assertSame(10, $transaction->lots);
        $this->assertNull($transaction->fee);
    }

    /** PF-2 */
    public function test_a_transaction_needs_a_stock_lots_and_a_price(): void
    {
        $this->portfolio();

        Livewire::actingAs($this->user)->test(PortfolioPage::class)
            ->call('startTransaction')
            ->call('saveTransaction')
            ->assertHasErrors(['transaction.stock_id', 'transaction.lots', 'transaction.price']);
    }

    /** PF-3 */
    public function test_a_sell_larger_than_the_holding_shows_a_localized_message(): void
    {
        $portfolio = $this->portfolio();
        Transaction::factory()->create(['portfolio_id' => $portfolio->id, 'stock_id' => $this->bbca->id, 'lots' => 5, 'price' => 9000, 'traded_on' => '2026-12-01']);

        Livewire::actingAs($this->user)->test(PortfolioPage::class)
            ->call('startTransaction')
            ->call('pickStock', $this->bbca->id)
            ->set('transaction.type', 'sell')
            ->set('transaction.lots', '8')
            ->set('transaction.price', '9500')
            ->set('transaction.traded_on', '2026-12-10')
            ->call('saveTransaction')
            ->assertHasErrors('transaction.lots')
            ->assertSee('Cannot sell 800 shares of BBCA on 10 Dec 2026: only 500 are held then.');

        $this->assertSame(1, $portfolio->transactions()->count());

        $this->user->update(['locale' => 'id']);
        app()->setLocale('id');

        Livewire::actingAs($this->user)->test(PortfolioPage::class)
            ->call('startTransaction')
            ->call('pickStock', $this->bbca->id)
            ->set('transaction.type', 'sell')
            ->set('transaction.lots', '8')
            ->set('transaction.price', '9500')
            ->set('transaction.traded_on', '2026-12-10')
            ->call('saveTransaction')
            ->assertSee('Tidak bisa menjual 800 saham BBCA pada 10 Des 2026: hanya 500 saham yang dimiliki saat itu.');
    }

    /** PF-2 */
    public function test_a_user_edits_and_deletes_a_transaction(): void
    {
        $portfolio = $this->portfolio();
        $transaction = Transaction::factory()->create(['portfolio_id' => $portfolio->id, 'stock_id' => $this->bbca->id, 'lots' => 5, 'price' => 9000, 'traded_on' => '2026-12-01']);

        Livewire::actingAs($this->user)->test(PortfolioPage::class)
            ->call('editTransaction', $transaction->id)
            ->assertSet('transaction.lots', '5')
            ->assertSet('stockQuery', 'BBCA')
            ->set('transaction.lots', '7')
            ->set('transaction.fee', '1234')
            ->call('saveTransaction')
            ->assertHasNoErrors()
            ->call('deleteTransaction', $transaction->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('transactions', ['id' => $transaction->id]);
    }

    /** PF-3 */
    public function test_deleting_a_buy_that_covers_a_later_sell_is_refused(): void
    {
        $portfolio = $this->portfolio();
        $buy = Transaction::factory()->create(['portfolio_id' => $portfolio->id, 'stock_id' => $this->bbca->id, 'lots' => 5, 'traded_on' => '2026-12-01']);
        Transaction::factory()->sell()->create(['portfolio_id' => $portfolio->id, 'stock_id' => $this->bbca->id, 'lots' => 3, 'traded_on' => '2026-12-05']);

        Livewire::actingAs($this->user)->test(PortfolioPage::class)
            ->call('deleteTransaction', $buy->id)
            ->assertHasErrors('transactionDelete');

        $this->assertDatabaseHas('transactions', ['id' => $buy->id]);
    }

    /** PF-4 */
    public function test_holdings_and_totals_show_values_and_dashes_without_a_quote(): void
    {
        $portfolio = $this->portfolio();
        $noQuote = Stock::factory()->create(['ticker' => 'GOTO', 'price' => null, 'previous_close' => null]);
        StockQuote::factory()->create(['stock_id' => $this->bbca->id, 'price' => 10000, 'previous_close' => 9900, 'as_of' => now()]);
        Transaction::factory()->create(['portfolio_id' => $portfolio->id, 'stock_id' => $this->bbca->id, 'lots' => 10, 'price' => 9000, 'traded_on' => '2026-12-01']);
        Transaction::factory()->create(['portfolio_id' => $portfolio->id, 'stock_id' => $noQuote->id, 'lots' => 1, 'price' => 100, 'traded_on' => '2026-12-01']);

        $this->actingAs($this->user)->get(route('portfolio'))
            ->assertOk()
            ->assertSee('data-holding="BBCA"', false)
            ->assertSee('data-holding="GOTO"', false)
            ->assertSee('Rp 10,000,000')
            ->assertSee('N/A');
    }

    /** PF-5 */
    public function test_a_user_edits_and_deletes_an_expected_dividend(): void
    {
        $portfolio = $this->portfolio();
        $dividend = PortfolioDividend::factory()->create(['portfolio_id' => $portfolio->id, 'stock_id' => $this->bbca->id, 'shares' => 1000, 'amount_per_share' => 100, 'gross' => 100000, 'tax' => 10000, 'net' => 90000]);

        Livewire::actingAs($this->user)->test(PortfolioPage::class)
            ->assertSee('Expected')
            ->call('editDividend', $dividend->id)
            ->assertSet('dividend.shares', '1000')
            ->set('dividend.amount_per_share', '150')
            ->call('saveDividend')
            ->assertHasNoErrors()
            ->assertSee('Edited');

        $dividend->refresh();
        $this->assertSame(DividendStatus::Edited, $dividend->status);
        $this->assertSame('150000.00', (string) $dividend->gross);
        $this->assertSame('135000.00', (string) $dividend->net);

        Livewire::actingAs($this->user)->test(PortfolioPage::class)->call('deleteDividend', $dividend->id);
        $this->assertSoftDeleted('portfolio_dividends', ['id' => $dividend->id]);
    }

    /** PF-6 */
    public function test_the_value_chart_renders_from_daily_closes(): void
    {
        $portfolio = $this->portfolio();
        Transaction::factory()->create(['portfolio_id' => $portfolio->id, 'stock_id' => $this->bbca->id, 'lots' => 10, 'price' => 9000, 'traded_on' => '2026-12-01']);
        StockPrice::factory()->create(['stock_id' => $this->bbca->id, 'date' => '2026-12-02', 'close' => 9100]);
        StockPrice::factory()->create(['stock_id' => $this->bbca->id, 'date' => '2026-12-03', 'close' => 9200]);

        Livewire::actingAs($this->user)->test(PortfolioPage::class)
            ->assertSee('priceChart', false)
            ->assertSee('2026-12-03', false)
            ->call('setChartRange', '1M')
            ->assertDispatched('chart-data');
    }

    /** PF-6 */
    public function test_the_chart_shows_an_empty_message_without_price_history(): void
    {
        $this->portfolio();

        Livewire::actingAs($this->user)->test(PortfolioPage::class)
            ->assertDontSee('priceChart', false)
            ->assertSee('The value chart appears once you have transactions and price history.');
    }

    public function test_another_users_portfolio_is_never_shown_or_selectable(): void
    {
        $this->portfolio();
        $other = User::factory()->create();
        $theirs = Portfolio::factory()->create(['user_id' => $other->id, 'name' => 'Secret']);
        Transaction::factory()->create(['portfolio_id' => $theirs->id, 'stock_id' => $this->bbca->id]);

        $this->actingAs($this->user)->get(route('portfolio', ['p' => $theirs->id]))
            ->assertOk()->assertDontSee('Secret')->assertDontSee('data-holding="BBCA"', false);

        Livewire::actingAs($this->user)->test(PortfolioPage::class)->call('selectPortfolio', $theirs->id)->assertNotFound();
    }

    public function test_another_users_transactions_and_dividends_cannot_be_changed(): void
    {
        $mine = $this->portfolio();
        $theirs = Portfolio::factory()->create(['user_id' => User::factory()->create()->id]);
        $transaction = Transaction::factory()->create(['portfolio_id' => $theirs->id, 'stock_id' => $this->bbca->id]);
        $dividend = PortfolioDividend::factory()->create(['portfolio_id' => $theirs->id, 'stock_id' => $this->bbca->id]);

        foreach ([['editTransaction', $transaction->id], ['deleteTransaction', $transaction->id], ['editDividend', $dividend->id], ['deleteDividend', $dividend->id]] as [$method, $id]) {
            Livewire::actingAs($this->user)->test(PortfolioPage::class)->call($method, $id)->assertNotFound();
        }

        $this->assertDatabaseHas('transactions', ['id' => $transaction->id]);
        $this->assertNotSoftDeleted('portfolio_dividends', ['id' => $dividend->id]);
        $this->assertNotSame($mine->id, $theirs->id);
    }
}
