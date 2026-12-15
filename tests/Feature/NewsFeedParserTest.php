<?php

namespace Tests\Feature;

use App\Services\News\FeedEntry;
use App\Services\News\FeedParser;
use App\Services\News\NewsFeed;
use App\Services\News\TextCleaner;
use App\Services\News\UrlNormalizer;
use App\Services\StockData\StockDataUnavailableException;
use Tests\Support\FakesNews;
use Tests\TestCase;

class NewsFeedParserTest extends TestCase
{
    use FakesNews;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpNews();
    }

    /**
     * @return list<FeedEntry>
     */
    private function parse(string $fixture, string $key = 'test'): array
    {
        return app(FeedParser::class)->parse($this->newsFixture($fixture), new NewsFeed($key, 'Test', 'https://example.test/rss'));
    }

    public function test_news_1_every_configured_feed_fixture_parses_into_five_entries(): void
    {
        $this->assertSame(['cnbc', 'kontan', 'idx', 'detik', 'antara'], array_keys(config('news.feeds')));

        foreach (array_keys(config('news.feeds')) as $key) {
            $entries = $this->parse($key, $key);

            $this->assertCount(5, $entries, $key);

            foreach ($entries as $entry) {
                $this->assertNotSame('', $entry->headline);
                $this->assertStringStartsWith('https://', $entry->url);
                $this->assertSame('2026-12-15', $entry->publishedAt->setTimezone('Asia/Jakarta')->toDateString());
            }
        }
    }

    public function test_news_1_cnbc_uses_guid_as_url_and_strips_the_image_from_the_description(): void
    {
        $first = $this->parse('cnbc')[0];

        $this->assertSame('Emiten Haji Isam (PACK) Duet Bareng Taipan China Caplok Tambang Nikel', $first->headline);
        $this->assertStringStartsWith('https://www.cnbcindonesia.com/market/20261215123916-17-794320/', $first->url);
        $this->assertStringStartsWith('PACK rencanakan ekspansi', $first->snippet);
        $this->assertStringNotContainsString('<', $first->snippet);
        $this->assertSame('2026-12-15 13:10:23', $first->publishedAt->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'));
    }

    public function test_news_1_kontan_cdata_links_and_html_entities_in_descriptions(): void
    {
        $first = $this->parse('kontan')[0];

        $this->assertSame('https://investasi.kontan.co.id/news/hetzer-medical-meds-raih-fasilitas-kredit-rp-10-miliar-ini-rencana-penggunaannya', $first->url);
        $this->assertStringStartsWith('MEDS memperoleh fasilitas kredit', $first->snippet);
        $this->assertStringNotContainsString('&nbsp;', $first->snippet);
    }

    public function test_news_1_detik_double_encoded_ampersand_in_a_headline_is_decoded(): void
    {
        $this->assertSame('Miras & Rokok Ilegal Senilai Rp 7,2 Miliar Dimusnahkan!', $this->parse('detik')[0]->headline);
    }

    public function test_news_1_antara_and_idx_parse_with_media_namespaces_present(): void
    {
        $this->assertSame('Bapanas perkuat pasokan perajin tahu tempe lewat GPM kedelai', $this->parse('antara')[0]->headline);
        $this->assertSame('https://www.idxchannel.com/market-news/perluas-diversifikasi-bisnis-cipta-perdana-part-gandeng-brin-garap-alat-pertanian', $this->parse('idx')[0]->url);
    }

    public function test_news_1_atom_feed_reads_alternate_link_summary_and_iso_dates(): void
    {
        $entries = $this->parse('atom');

        $this->assertCount(2, $entries, 'The entry without a link is skipped.');
        $this->assertSame('BBCA & BBRI lead gains', $entries[0]->headline);
        $this->assertStringStartsWith('https://example.test/news/bbca-bbri', $entries[0]->url);
        $this->assertSame('Shares of BBCA rose 2%.', $entries[0]->snippet);
        $this->assertSame('2026-12-15 06:30:00', $entries[0]->publishedAt->utc()->format('Y-m-d H:i:s'));
        $this->assertNull($entries[1]->snippet, 'A missing summary gives no snippet.');
    }

    public function test_news_1_rfc_822_dates_with_wib_wita_and_missing_zone_are_read_in_indonesian_time(): void
    {
        $entries = $this->parse('rss-edge');

        $this->assertSame('2026-12-15 03:00:00', $entries[0]->publishedAt->utc()->format('Y-m-d H:i:s'), 'WIB is +0700');
        $this->assertSame('2026-12-15 02:00:00', $entries[2]->publishedAt->utc()->format('Y-m-d H:i:s'), 'WITA is +0800');
        $this->assertSame('2026-12-15 03:00:00', $entries[3]->publishedAt->utc()->format('Y-m-d H:i:s'), 'dc:date is the fallback');

        $parser = app(FeedParser::class);
        $this->assertSame('2026-12-15 03:00:00', $parser->date('Tue, 15 Dec 2026 10:00:00')->utc()->format('Y-m-d H:i:s'), 'No zone means WIB');
        $this->assertNull($parser->date('not a date'));
    }

    public function test_news_2_whitespace_is_collapsed_and_entries_without_a_title_are_skipped(): void
    {
        $entries = $this->parse('rss-edge');

        $this->assertCount(4, $entries);
        $this->assertSame('Rupiah menguat tipis', $entries[0]->headline);
        $this->assertNull($entries[0]->snippet, 'A missing description gives no snippet.');
        $this->assertSame('Plain & simple text.', $entries[2]->snippet);
        $this->assertSame('https://example.test/news/guid-only', $entries[3]->url);
    }

    public function test_news_2_snippet_is_at_most_300_characters_cut_on_a_word_with_an_ellipsis_and_ignores_full_content(): void
    {
        $long = $this->parse('rss-edge')[1];

        $this->assertLessThanOrEqual(300, mb_strlen($long->snippet));
        $this->assertStringEndsWith('…', $long->snippet);
        $this->assertStringStartsWith('Lorem ipsum dolor sit amet', $long->snippet);
        $this->assertStringNotContainsString('FULL ARTICLE', $long->snippet);
        $this->assertStringNotContainsString('<', $long->snippet);
        $this->assertMatchesRegularExpression('/\w…$/u', $long->snippet);
    }

    public function test_news_2_truncate_keeps_short_text_and_never_exceeds_the_limit(): void
    {
        $this->assertSame('short text', TextCleaner::truncate('short text', 300));
        $this->assertSame('aaaa bbbb…', TextCleaner::truncate('aaaa bbbb cccc', 11));
        $this->assertSame(10, mb_strlen(TextCleaner::truncate(str_repeat('x', 50), 10)), 'A single long word is cut hard.');
    }

    public function test_news_3_url_normalization_trims_and_drops_utm_parameters_and_fragments(): void
    {
        $this->assertSame(
            'https://example.test/news/rupiah?id=7',
            UrlNormalizer::normalize("  https://Example.test/news/rupiah?utm_source=rss&utm_medium=feed&id=7#komentar \n"),
        );
        $this->assertSame('https://example.test/a', UrlNormalizer::normalize('https://example.test/a?utm_campaign=x'));
        $this->assertSame('https://example.test/a?b=1&c=2', UrlNormalizer::normalize('https://example.test/a?b=1&c=2'));
        $this->assertSame(UrlNormalizer::hash('https://example.test/a'), UrlNormalizer::hash(UrlNormalizer::normalize('https://example.test/a#x')));
    }

    public function test_news_1_a_body_that_is_not_xml_is_reported_as_unavailable(): void
    {
        $this->expectException(StockDataUnavailableException::class);
        $this->expectExceptionMessage('could not be parsed');

        $this->parse('malformed');
    }

    public function test_news_1_bare_ampersands_and_html_entities_outside_cdata_are_repaired(): void
    {
        $xml = '<rss version="2.0"><channel><item><title>Laba &amp; rugi&nbsp;naik R&D</title><link>https://example.test/x</link></item></channel></rss>';

        $entries = app(FeedParser::class)->parse($xml, new NewsFeed('test', 'Test', 'https://example.test'));

        $this->assertSame('Laba & rugi naik R&D', $entries[0]->headline);
    }
}
