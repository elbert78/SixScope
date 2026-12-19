<?php

namespace Tests\Support;

use App\Services\StockData\TradingView\TradingViewScanner;
use App\Support\Sleeper;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Network-free market data tests: Http::fake with JSON fixtures shaped like the real Yahoo responses.
 * Call setUpMarketData() from setUp() after parent::setUp().
 */
trait FakesMarketData
{
    protected FakeSleeper $sleeper;

    /** Tuesday 2026-12-15, 16:45 WIB (after the close, before nothing else is scheduled). */
    protected function setUpMarketData(string $now = '2026-12-15 16:45:00'): void
    {
        Http::preventStrayRequests();
        Cache::flush();
        $this->sleeper = new FakeSleeper;
        $this->app->instance(Sleeper::class, $this->sleeper);
        $this->travelTo(CarbonImmutable::parse($now, 'Asia/Jakarta'));
        config([
            'stockdata.yahoo.throttle_ms' => 0,
            'universe.lq45' => ['BBCA' => ['name' => 'Bank Central Asia Tbk', 'sector' => 'Financial Services']],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function yahooFixture(string $name): array
    {
        return json_decode(file_get_contents(base_path("tests/Fixtures/yahoo/{$name}.json")), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * Fakes the cookie, crumb and v8 chart endpoints (daily bars with events).
     * Charts: "^" symbols use chart-index.json (chart-index-no-today.json when $chart is not "chart"), "NOPE.JK" is a 404, everything else uses $chart.
     */
    protected function fakeYahoo(string $chart = 'chart'): void
    {
        Http::fake([
            'fc.yahoo.com*' => Http::response('', 404, ['Set-Cookie' => 'A3=d=test; Domain=.yahoo.com; Path=/']),
            'query1.finance.yahoo.com/v1/test/getcrumb*' => Http::response('crumb123'),
            'query1.finance.yahoo.com/v8/finance/chart/*' => function (Request $request) use ($chart) {
                $symbol = rawurldecode(basename(parse_url($request->url(), PHP_URL_PATH)));

                return match (true) {
                    $symbol === 'NOPE.JK' => Http::response(['chart' => ['result' => null, 'error' => ['code' => 'Not Found']]], 404),
                    str_starts_with($symbol, '^') => Http::response($this->yahooFixture($chart === 'chart' ? 'chart-index' : 'chart-index-no-today')),
                    default => Http::response($this->yahooFixture($chart)),
                };
            },
        ]);
    }

    /**
     * Fakes the v8 chart endpoint for the 5-minute (intraday) and daily requests of the Price Chart.
     * Intraday: a symbol listed in $intraday answers with its bars, any other symbol is a 404.
     * Daily: answered from the $daily fixture, or a 404 when null.
     *
     * @param  array<string, array<string, float>>  $intraday  Yahoo symbol such as "BBCA.JK" => ['2026-12-15 09:00' (WIB) => price]
     */
    protected function fakeYahooCharts(array $intraday = [], ?string $daily = null): void
    {
        $this->replaceHttpFake(['query1.finance.yahoo.com/v8/finance/chart/*' => function (Request $request) use ($intraday, $daily) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
            $symbol = rawurldecode(basename(parse_url($request->url(), PHP_URL_PATH)));
            $notFound = Http::response(['chart' => ['result' => null, 'error' => ['code' => 'Not Found']]], 404);

            if (($query['interval'] ?? '') !== '5m') {
                return $daily === null ? $notFound : Http::response($this->yahooFixture($daily));
            }

            if (! array_key_exists($symbol, $intraday)) {
                return $notFound;
            }

            $timestamps = array_map(fn (string $time): int => CarbonImmutable::parse($time, 'Asia/Jakarta')->getTimestamp(), array_keys($intraday[$symbol]));

            return Http::response(['chart' => ['result' => [[
                'meta' => ['symbol' => $symbol, 'gmtoffset' => 25200, 'dataGranularity' => '5m', 'range' => '5d'],
                'timestamp' => $timestamps,
                'indicators' => ['quote' => [['close' => array_values($intraday[$symbol])]]],
            ]], 'error' => null]]);
        }]);
    }

    /**
     * One scanner row, e.g. scannerRow('BBCA', ['close' => 9000, 'change_abs' => 50, 'sector' => 'Finance']).
     * Keys are scanner column names (TradingViewScanner::COLUMNS); unset columns are null.
     *
     * @param  array<string, mixed>  $values
     * @return array{s: string, d: list<mixed>}
     */
    protected function scannerRow(string $ticker, array $values = []): array
    {
        $values += ['description' => "PT {$ticker} Tbk", 'close' => 1000.0, 'change_abs' => 10.0, 'time' => CarbonImmutable::parse('2026-12-15 09:00:00', 'Asia/Jakarta')->getTimestamp()];

        return [
            's' => str_contains($ticker, ':') ? $ticker : "IDX:{$ticker}",
            'd' => array_map(fn (string $column) => $values[$column] ?? null, TradingViewScanner::COLUMNS),
        ];
    }

    /**
     * Fakes the scanner: a request with symbols.tickers gets those rows, any other request gets every row.
     *
     * @param  list<array{s: string, d: list<mixed>}>  $rows
     */
    protected function fakeTradingView(array $rows): void
    {
        $indices = array_values((array) config('universe.index_symbols'));

        $this->replaceHttpFake(['scanner.tradingview.com/*' => function (Request $request) use ($rows, $indices) {
            $tickers = $request->data()['symbols']['tickers'] ?? null;
            $data = $tickers === null
                ? array_values(array_filter($rows, fn (array $row) => ! in_array($row['s'], $indices, true)))
                : array_values(array_filter($rows, fn (array $row) => in_array($row['s'], $tickers, true)));

            return Http::response(['totalCount' => count($data), 'data' => $data]);
        }]);
    }

    protected function fakeTradingViewFailing(int $status = 503): void
    {
        $this->replaceHttpFake(['scanner.tradingview.com/*' => Http::response('Service Unavailable', $status)]);
    }

    /**
     * Http::fake keeps the first matching stub, so a test that changes the scanner's answer starts from a clean factory.
     *
     * @param  array<string, mixed>  $stubs
     */
    protected function replaceHttpFake(array $stubs): void
    {
        Http::swap($factory = new HttpFactory);
        $factory->preventStrayRequests();
        $factory->fake($stubs);
    }

    protected function fakeYahooFailing(int $status = 429): void
    {
        Http::fake(['*yahoo.com*' => Http::response('Too Many Requests', $status)]);
    }

    protected function fakeGithub(): void
    {
        Http::fake([
            'raw.githubusercontent.com/fzn0x/idx/main/data/holidays.csv' => Http::response(file_get_contents(base_path('tests/Fixtures/holidays.csv'))),
        ]);
    }

    protected function requestCount(string $urlFragment): int
    {
        return Http::recorded(fn (Request $request) => str_contains($request->url(), $urlFragment))->count();
    }
}
