<?php

namespace Tests\Support;

use App\Support\Sleeper;
use Carbon\CarbonImmutable;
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
            'universe.minimum_rows' => 1,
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
     * Fakes the cookie, crumb, v7 quote and v8 chart endpoints.
     * Quotes: fixture symbols are answered from quote.json, "ST<digits>.JK" symbols clone the BBCA entry, anything else is unknown.
     * Charts: "^" symbols use chart-index.json (chart-index-no-today.json when $chart is not "chart"), "NOPE.JK" is a 404, everything else uses $chart.
     */
    protected function fakeYahoo(string $chart = 'chart'): void
    {
        $quotes = collect($this->yahooFixture('quote')['quoteResponse']['result'])->keyBy('symbol');

        Http::fake([
            'fc.yahoo.com*' => Http::response('', 404, ['Set-Cookie' => 'A3=d=test; Domain=.yahoo.com; Path=/']),
            'query1.finance.yahoo.com/v1/test/getcrumb*' => Http::response('crumb123'),
            'query1.finance.yahoo.com/v7/finance/quote*' => function (Request $request) use ($quotes) {
                parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
                $result = [];

                foreach (explode(',', $query['symbols'] ?? '') as $symbol) {
                    if ($quotes->has($symbol)) {
                        $result[] = $quotes[$symbol];
                    } elseif (preg_match('/^ST\d+\.JK$/', $symbol)) {
                        $result[] = ['symbol' => $symbol] + $quotes['BBCA.JK'];
                    }
                }

                return Http::response(['quoteResponse' => ['result' => $result, 'error' => null]]);
            },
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

    protected function fakeYahooFailing(int $status = 429): void
    {
        Http::fake(['*yahoo.com*' => Http::response('Too Many Requests', $status)]);
    }

    protected function fakeGithub(): void
    {
        Http::fake([
            'raw.githubusercontent.com/fzn0x/idx/main/data/universe.csv' => Http::response(file_get_contents(base_path('tests/Fixtures/universe.csv'))),
            'raw.githubusercontent.com/fzn0x/idx/main/data/holidays.csv' => Http::response(file_get_contents(base_path('tests/Fixtures/holidays.csv'))),
        ]);
    }

    protected function requestCount(string $urlFragment): int
    {
        return Http::recorded(fn (Request $request) => str_contains($request->url(), $urlFragment))->count();
    }
}
