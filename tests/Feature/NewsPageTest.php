<?php

namespace Tests\Feature;

use App\Livewire\News;
use App\Livewire\StockShow;
use App\Models\NewsItem;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NewsPageTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    private function tagged(Stock $stock, array $attributes = []): NewsItem
    {
        $item = NewsItem::factory()->create($attributes);
        $item->stocks()->attach($stock, ['matched_on' => 'ticker']);

        return $item;
    }

    public function test_guests_are_redirected_to_login(): void
    {
        auth()->logout();

        $this->get(route('news'))->assertRedirect(route('login'));
    }

    /** NEWS-6 */
    public function test_the_page_lists_headlines_with_outbound_links_source_and_ticker_badges(): void
    {
        $stock = Stock::factory()->create(['ticker' => 'BBCA']);
        $item = $this->tagged($stock, ['headline' => 'BBCA bagi dividen', 'url' => 'https://example.com/a', 'source' => 'kontan']);

        $this->get(route('news'))
            ->assertOk()
            ->assertSee('BBCA bagi dividen')
            ->assertSee('Kontan Investasi')
            ->assertSee('href="https://example.com/a" target="_blank" rel="noopener"', false)
            ->assertSee(route('stocks.show', $stock), false);

        $this->assertNotNull($item);
    }

    /** NEWS-6 */
    public function test_an_empty_page_shows_an_empty_state(): void
    {
        $this->get(route('news'))->assertSeeHtml('data-empty-news')->assertSee('No news yet.');
    }

    /** NEWS-6 */
    public function test_filters_by_source(): void
    {
        NewsItem::factory()->fromSource('cnbc')->create(['headline' => 'From CNBC']);
        NewsItem::factory()->fromSource('kontan')->create(['headline' => 'From Kontan']);

        Livewire::test(News::class)->set('source', 'kontan')->assertSee('From Kontan')->assertDontSee('From CNBC');
    }

    /** NEWS-6 */
    public function test_filters_by_ticker(): void
    {
        $this->tagged(Stock::factory()->create(['ticker' => 'BBCA']), ['headline' => 'About BBCA']);
        $this->tagged(Stock::factory()->create(['ticker' => 'TLKM']), ['headline' => 'About TLKM']);

        Livewire::test(News::class)->set('ticker', 'bbca')->assertSee('About BBCA')->assertDontSee('About TLKM');
    }

    /** NEWS-6 */
    public function test_filters_by_my_watchlist(): void
    {
        $mine = Stock::factory()->create(['ticker' => 'BBCA']);
        $this->user->watchlistStocks()->attach($mine);
        $this->tagged($mine, ['headline' => 'Mine story']);
        $this->tagged(Stock::factory()->create(['ticker' => 'TLKM']), ['headline' => 'Other story']);

        Livewire::test(News::class)->set('watchlistOnly', true)->assertSee('Mine story')->assertDontSee('Other story');
    }

    /** NEWS-6 */
    public function test_filters_listing_events_only_and_marks_them_with_a_badge(): void
    {
        NewsItem::factory()->listingEvent()->create(['headline' => 'IPO announced']);
        NewsItem::factory()->create(['headline' => 'Plain story']);

        Livewire::test(News::class)->assertSeeHtml('data-badge="listing-event"')
            ->set('listingOnly', true)->assertSee('IPO announced')->assertDontSee('Plain story');
    }

    /** NEWS-6 */
    public function test_filters_by_free_text_search(): void
    {
        NewsItem::factory()->create(['headline' => 'Laba bank naik']);
        NewsItem::factory()->create(['headline' => 'Harga batu bara turun']);

        Livewire::test(News::class)->set('search', 'batu bara')->assertSee('Harga batu bara turun')->assertDontSee('Laba bank naik');
    }

    /** NEWS-6 */
    public function test_filters_live_in_the_query_string_and_can_be_cleared(): void
    {
        NewsItem::factory()->fromSource('cnbc')->create(['headline' => 'From CNBC']);
        NewsItem::factory()->fromSource('kontan')->create(['headline' => 'From Kontan']);

        $this->get(route('news', ['source' => 'cnbc']))->assertSee('From CNBC')->assertDontSee('From Kontan');

        Livewire::withQueryParams(['source' => 'cnbc'])->test(News::class)->call('clearFilters')->assertSet('source', '')->assertSee('From Kontan');
    }

    /** NEWS-6 */
    public function test_the_list_is_paginated(): void
    {
        NewsItem::factory()->count(News::PER_PAGE + 3)->create();

        Livewire::test(News::class)->assertViewHas('items', fn ($items) => $items->count() === News::PER_PAGE && $items->total() === News::PER_PAGE + 3);
    }

    /** I18N */
    public function test_the_page_chrome_is_translated_but_headlines_are_not(): void
    {
        $this->user->update(['locale' => 'id']);
        NewsItem::factory()->create(['headline' => 'Original English headline']);

        $this->get(route('news'))->assertSee('Cari judul berita')->assertSee('Original English headline');
    }

    /** STK-10 */
    public function test_the_stock_news_tab_shows_only_that_stocks_items(): void
    {
        $bbca = Stock::factory()->create(['ticker' => 'BBCA']);
        $this->tagged($bbca, ['headline' => 'BBCA story']);
        $this->tagged(Stock::factory()->create(['ticker' => 'TLKM']), ['headline' => 'TLKM story']);
        NewsItem::factory()->create(['headline' => 'Untagged story']);

        Livewire::withQueryParams(['tab' => 'news'])->test(StockShow::class, ['stock' => $bbca])
            ->assertSee('BBCA story')
            ->assertDontSee('TLKM story')
            ->assertDontSee('Untagged story');
    }

    /** STK-10 */
    public function test_the_stock_news_tab_has_a_label_and_an_empty_state(): void
    {
        $stock = Stock::factory()->create(['ticker' => 'BBCA']);

        $this->get(route('stocks.show', ['stock' => $stock, 'tab' => 'news']))
            ->assertSeeHtml('data-tab="news"')
            ->assertSee('No news tagged with BBCA yet.');
    }

    public function test_the_stock_header_links_to_add_an_alert_for_the_ticker(): void
    {
        $stock = Stock::factory()->create(['ticker' => 'BBCA']);

        $this->get(route('stocks.show', $stock))->assertSee('/alerts?ticker=BBCA', false);
    }
}
