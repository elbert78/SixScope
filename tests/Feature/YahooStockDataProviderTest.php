<?php

namespace Tests\Feature;

use App\Services\StockData\StockDataUnavailableException;
use App\Services\StockData\YahooStockDataProvider;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class YahooStockDataProviderTest extends TestCase
{
    private function chartPayload(): array
    {
        $t1 = CarbonImmutable::parse('2026-11-27 09:00:00', 'Asia/Jakarta')->timestamp;
        $t2 = CarbonImmutable::parse('2026-11-30 09:00:00', 'Asia/Jakarta')->timestamp;

        return ['chart' => ['result' => [[
            'meta' => ['regularMarketPrice' => 10100.0, 'chartPreviousClose' => 8000.0, 'gmtoffset' => 25200, 'longName' => 'Bank Central Asia Tbk'],
            'timestamp' => [$t1, $t2],
            'indicators' => ['quote' => [['close' => [10000.0, 10100.0]]]],
        ]], 'error' => null]];
    }

    private function summaryPayload(array $overrides = []): array
    {
        return ['quoteSummary' => ['result' => [array_replace_recursive([
            'summaryProfile' => ['sector' => 'Financial Services', 'longBusinessSummary' => 'A bank.'],
            'summaryDetail' => [
                'marketCap' => ['raw' => 1_200_000_000_000_000],
                'trailingPE' => ['raw' => 24.5],
                'dividendYield' => ['raw' => 0.0325],
            ],
            'financialData' => ['revenueGrowth' => ['raw' => 0.12]],
        ], $overrides)], 'error' => null]];
    }

    private function freshHttp(): void
    {
        Cache::flush();
        Http::swap(new Factory);
    }

    private function fakeYahoo(array $summary): void
    {
        $this->freshHttp();
        Http::fake([
            'fc.yahoo.com*' => Http::response('', 404, ['Set-Cookie' => 'A3=abc; Domain=.yahoo.com; Path=/']),
            '*/v1/test/getcrumb' => Http::response('crumb123'),
            '*/v8/finance/chart/*' => Http::response($this->chartPayload()),
            '*/v10/finance/quoteSummary/*' => Http::response($summary),
        ]);
    }

    public function test_quote_parses_chart_and_summary_using_crumb_flow(): void
    {
        $this->fakeYahoo($this->summaryPayload());

        $quote = (new YahooStockDataProvider)->quote('BBCA');

        $this->assertSame('BBCA', $quote->ticker);
        $this->assertSame('Bank Central Asia Tbk', $quote->name);
        $this->assertSame('Financial Services', $quote->sector);
        $this->assertSame('A bank.', $quote->description);
        $this->assertSame(10100.0, $quote->price);
        $this->assertSame(10000.0, $quote->previousClose);
        $this->assertSame(1.2e15, $quote->marketCap);
        $this->assertSame(24.5, $quote->peRatio);
        $this->assertEqualsWithDelta(3.25, $quote->dividendYield, 0.0001);
        $this->assertEqualsWithDelta(12.0, $quote->revenueGrowth, 0.0001);
        $this->assertSame('2026-11-30', $quote->dataDate->toDateString());

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'BBCA.JK') && str_contains($r->url(), 'range=5y'));
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'quoteSummary') && str_contains($r->url(), 'crumb=crumb123') && $r->header('Cookie') === ['A3=abc']);
    }

    public function test_non_positive_pe_is_null_and_missing_dividend_is_zero(): void
    {
        $summary = $this->summaryPayload();
        unset($summary['quoteSummary']['result'][0]['summaryDetail']['dividendYield']);
        $this->fakeYahoo($summary);

        $quote = (new YahooStockDataProvider)->quote('BBCA');
        $this->assertSame(0.0, $quote->dividendYield);

        $this->fakeYahoo($this->summaryPayload(['summaryDetail' => ['trailingPE' => ['raw' => -3.2]]]));
        $this->assertNull((new YahooStockDataProvider)->quote('BBCA')->peRatio);

        $summary = $this->summaryPayload();
        unset($summary['quoteSummary']['result'][0]['summaryDetail']['trailingPE'], $summary['quoteSummary']['result'][0]['financialData']);
        $this->fakeYahoo($summary);
        $quote = (new YahooStockDataProvider)->quote('BBCA');
        $this->assertNull($quote->peRatio);
        $this->assertNull($quote->revenueGrowth);
    }

    public function test_history_filters_from_date(): void
    {
        $this->fakeYahoo($this->summaryPayload());

        $history = (new YahooStockDataProvider)->history('BBCA', CarbonImmutable::parse('2026-11-30'));

        $this->assertSame(['2026-11-30' => 10100.0], $history);
    }

    public function test_index_returns_snapshot_or_null_when_unknown(): void
    {
        $this->fakeYahoo($this->summaryPayload());
        $index = (new YahooStockDataProvider)->index('^JKSE');
        $this->assertSame(10100.0, $index->value);
        $this->assertSame(10000.0, $index->previousClose);

        $this->freshHttp();
        Http::fake(['*/v8/finance/chart/*' => Http::response(['chart' => ['result' => null, 'error' => ['code' => 'Not Found']]], 404)]);
        $this->assertNull((new YahooStockDataProvider)->index('^JKLQ45'));
    }

    public function test_rate_limit_throws_unavailable(): void
    {
        $this->freshHttp();
        Http::fake(['*' => Http::response('Too Many Requests', 429)]);

        $this->expectException(StockDataUnavailableException::class);

        (new YahooStockDataProvider)->quote('BBCA');
    }

    public function test_malformed_payload_throws_unavailable(): void
    {
        $this->freshHttp();
        Http::fake(['*' => Http::response(['chart' => ['result' => null]])]);

        $this->expectException(StockDataUnavailableException::class);

        (new YahooStockDataProvider)->quote('BBCA');
    }

    public function test_unusable_crumb_throws_unavailable(): void
    {
        $this->freshHttp();
        Http::fake([
            'fc.yahoo.com*' => Http::response('', 404),
            '*/v1/test/getcrumb' => Http::response('<html>Too Many Requests</html>'),
            '*/v8/finance/chart/*' => Http::response($this->chartPayload()),
        ]);

        $this->expectException(StockDataUnavailableException::class);

        (new YahooStockDataProvider)->quote('BBCA');
    }
}
