<?php

namespace Tests\Feature;

use App\Models\NewsItem;
use App\Models\Stock;
use App\Services\News\ListingEventDetector;
use App\Services\News\NewsTagger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsTaggingTest extends TestCase
{
    use RefreshDatabase;

    private function stock(string $ticker, string $name, bool $active = true): Stock
    {
        return Stock::factory()->create(['ticker' => $ticker, 'name' => $name, 'is_active' => $active]);
    }

    /**
     * @return array<string, string> ticker => match type
     */
    private function tags(string $headline, ?string $snippet = null): array
    {
        $byId = Stock::pluck('ticker', 'id');
        $result = [];

        foreach (app(NewsTagger::class)->tag($headline, $snippet) as $id => $type) {
            $result[$byId[$id]] = $type->value;
        }

        ksort($result);

        return $result;
    }

    public function test_news_4_a_ticker_tags_as_a_whole_uppercase_word_in_the_headline_or_snippet(): void
    {
        $this->stock('BBCA', 'Bank Central Asia Tbk');
        $this->stock('BBRI', 'Bank Rakyat Indonesia (Persero) Tbk');

        $this->assertSame(['BBCA' => 'ticker'], $this->tags('Saham (BBCA) naik'));
        $this->assertSame(['BBRI' => 'ticker'], $this->tags('IHSG menguat', 'Dipimpin BBRI, sektor bank naik.'));
        $this->assertSame(['BBCA' => 'ticker', 'BBRI' => 'ticker'], $this->tags('BBCA, BBRI melemah'));
    }

    public function test_news_4_ticker_match_is_case_sensitive_and_whole_word_only(): void
    {
        $this->stock('BBCA', 'Bank Central Asia Tbk');

        $this->assertSame([], $this->tags('bbca naik'));
        $this->assertSame([], $this->tags('Bbca naik'));
        $this->assertSame([], $this->tags('XBBCAX naik, BBCAA turun'));
    }

    public function test_news_4_stoplisted_tickers_never_tag_on_the_ticker_match(): void
    {
        $this->stock('BANK', 'Some Issuer Tbk');
        $this->stock('BUMI', 'Bumi Resources Tbk');
        $this->stock('GOOD', 'Garudafood Putra Putri Jaya Tbk');

        $this->assertSame([], $this->tags('BANK sentral tahan suku bunga, GOOD DATA BUMI'));

        config(['news.tagging.ticker_stoplist' => []]);

        $this->assertSame(['BANK' => 'ticker', 'BUMI' => 'ticker', 'GOOD' => 'ticker'], $this->tags('BANK GOOD BUMI'));
    }

    public function test_news_4_a_stoplisted_ticker_can_still_tag_by_short_name(): void
    {
        $this->stock('BUMI', 'PT Bumi Resources Tbk');

        $this->assertSame(['BUMI' => 'name'], $this->tags('Bumi Resources cetak laba'));
        $this->assertSame([], $this->tags('BUMI naik'));
    }

    public function test_news_4_inactive_stocks_are_never_tagged(): void
    {
        $this->stock('BBCA', 'Bank Central Asia Tbk', active: false);

        $this->assertSame([], $this->tags('BBCA dan Bank Central Asia'));
    }

    public function test_news_4_short_name_strips_pt_tbk_and_persero_and_matches_case_insensitively_as_a_phrase(): void
    {
        $this->stock('TLKM', 'PT Telkom Indonesia (Persero) Tbk.');
        $this->stock('BBCA', 'BANK CENTRAL ASIA Tbk');

        $this->assertSame('telkom indonesia', NewsTagger::shortName('PT Telkom Indonesia (Persero) Tbk.'));
        $this->assertSame('bank central asia', NewsTagger::shortName('BANK CENTRAL ASIA Tbk'));
        $this->assertSame(['TLKM' => 'name'], $this->tags('Laba TELKOM INDONESIA tumbuh'));
        $this->assertSame(['BBCA' => 'name'], $this->tags('Bank Central Asia, emiten terbesar,'));
        $this->assertSame([], $this->tags('Telkom Selular', 'Indonesia Bank Asia Central'), 'Words out of order or split do not match.');
    }

    public function test_news_4_a_ticker_match_wins_over_a_name_match_and_each_stock_is_tagged_once(): void
    {
        $this->stock('BBCA', 'Bank Central Asia Tbk');

        $this->assertSame(['BBCA' => 'ticker'], $this->tags('Bank Central Asia (BBCA) cetak laba'));
    }

    public function test_news_4_short_names_must_have_two_words_or_five_characters(): void
    {
        $this->stock('AAAA', 'PT Adaro Tbk');
        $this->stock('BBBB', 'PT Gas Tbk');
        $this->stock('CCCC', 'PT Pura Mas Tbk');

        $this->assertSame(['AAAA' => 'name'], $this->tags('Adaro naik'), 'One word of 5+ characters.');
        $this->assertSame([], $this->tags('Gas naik'), 'One short word is too noisy.');
        $this->assertSame(['CCCC' => 'name'], $this->tags('Pura Mas naik'), 'Two words.');
    }

    public function test_news_4_retag_command_rebuilds_tags_and_listing_flags_for_existing_items(): void
    {
        $stock = $this->stock('BBCA', 'Bank Central Asia Tbk');
        $item = NewsItem::factory()->create(['headline' => 'BBCA umumkan listing perdana anak usaha', 'snippet' => null]);
        $stale = NewsItem::factory()->create(['headline' => 'Cuaca cerah', 'snippet' => null, 'is_listing_event' => true]);
        $stale->stocks()->attach($stock, ['matched_on' => 'ticker']);

        $this->artisan('news:retag')->assertSuccessful();

        $this->assertSame([$stock->id], $item->stocks()->pluck('stocks.id')->all());
        $this->assertTrue($item->refresh()->is_listing_event);
        $this->assertSame(0, $stale->stocks()->count());
        $this->assertFalse($stale->refresh()->is_listing_event);
    }

    public function test_news_5_english_and_indonesian_keywords_flag_a_listing_event_case_insensitively(): void
    {
        $detector = app(ListingEventDetector::class);

        foreach ([
            'Goto IPO next month', 'ipo perdana hari ini', 'Initial Public Offering of XYZ', 'Plan to delist from IDX',
            'Trading suspension lifted', 'Shares suspended', 'Relisting approved', 'Delisting of ABCD', 'New listing on IDX',
            'Listing perdana ABCD hari ini', 'Pencatatan perdana saham XYZ', 'Penawaran umum perdana dibuka',
            'BEI umumkan suspensi saham ABCD', 'Penghentian sementara perdagangan', 'Waskita Targetkan Gembok Saham Dibuka',
            'BEI cabut suspensi saham ABCD', 'UMA diumumkan BEI', 'Saham kena uma',
        ] as $headline) {
            $this->assertTrue($detector->matches($headline), $headline);
        }
    }

    public function test_news_5_keywords_match_whole_words_only_and_ordinary_headlines_are_not_flagged(): void
    {
        $detector = app(ListingEventDetector::class);

        foreach (['IHSG melemah di sesi pertama', 'Shipping rates rise', 'Gembokan pintu pabrik', 'Rupiah menguat', 'Pipo baru dibangun'] as $headline) {
            $this->assertFalse($detector->matches($headline), $headline);
        }
    }
}
