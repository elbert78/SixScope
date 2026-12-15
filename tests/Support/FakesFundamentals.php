<?php

namespace Tests\Support;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * Network-free fundamentals tests: the Yahoo cookie and crumb flow, v10 quoteSummary and the fundamentals timeseries,
 * answered from fixtures. Use together with FakesMarketData (setUpMarketData).
 */
trait FakesFundamentals
{
    /**
     * BBCA and GOTO have their own fixtures, "NOPE" is a 404 and "ST<digits>" clones BBCA.
     *
     * @param  array<string, mixed>|null  $bbcaTimeseries  replaces timeseries-bbca.json
     */
    protected function fakeYahooFundamentals(?array $bbcaTimeseries = null): void
    {
        $symbolOf = fn (Request $request): string => rawurldecode(basename(parse_url($request->url(), PHP_URL_PATH)));

        Http::fake([
            'fc.yahoo.com*' => Http::response('', 404, ['Set-Cookie' => 'A3=d=test; Domain=.yahoo.com; Path=/']),
            'query1.finance.yahoo.com/v1/test/getcrumb*' => Http::response('crumb123'),
            'query1.finance.yahoo.com/v10/finance/quoteSummary/*' => function (Request $request) use ($symbolOf) {
                return match (true) {
                    $symbolOf($request) === 'NOPE.JK' => Http::response(['quoteSummary' => ['result' => null, 'error' => ['code' => 'Not Found']]], 404),
                    $symbolOf($request) === 'GOTO.JK' => Http::response($this->yahooFixture('quote-summary-goto')),
                    default => Http::response($this->yahooFixture('quote-summary-bbca')),
                };
            },
            'query1.finance.yahoo.com/ws/fundamentals-timeseries/*' => function (Request $request) use ($symbolOf, $bbcaTimeseries) {
                return match (true) {
                    $symbolOf($request) === 'NOPE.JK' => Http::response(['finance' => ['error' => ['code' => 'Not Found']]], 404),
                    $symbolOf($request) === 'GOTO.JK' => Http::response($this->yahooFixture('timeseries-goto')),
                    default => Http::response($bbcaTimeseries ?? $this->yahooFixture('timeseries-bbca')),
                };
            },
        ]);
    }
}
