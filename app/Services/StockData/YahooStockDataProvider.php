<?php

namespace App\Services\StockData;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Unofficial, keyless Yahoo Finance provider. IDX symbols are TICKER.JK; indices keep their ^SYMBOL.
 * Any HTTP error, rate limit or malformed payload becomes a StockDataUnavailableException.
 */
class YahooStockDataProvider implements StockDataProvider
{
    private const CHART_URL = 'https://query1.finance.yahoo.com/v8/finance/chart/';

    private const SUMMARY_URL = 'https://query1.finance.yahoo.com/v10/finance/quoteSummary/';

    private const COOKIE_URL = 'https://fc.yahoo.com';

    private const CRUMB_URL = 'https://query1.finance.yahoo.com/v1/test/getcrumb';

    private const SESSION_CACHE_KEY = 'stockdata.yahoo.session';

    /** @var array<string, array{meta: array<string, mixed>, closes: array<string, float>}> */
    private array $charts = [];

    private ?float $lastRequestAt = null;

    public function quote(string $ticker): StockSnapshot
    {
        $ticker = strtoupper($ticker);
        $chart = $this->chart($ticker);
        $summary = $this->quoteSummary($ticker);

        $closes = $chart['closes'];
        $dates = array_keys($closes);
        $lastDate = end($dates) ?: null;

        $price = $this->number(Arr::get($chart['meta'], 'regularMarketPrice')) ?? ($closes ? end($closes) : null);
        $previousClose = count($closes) >= 2
            ? array_values($closes)[count($closes) - 2]
            : $this->number(Arr::get($chart['meta'], 'chartPreviousClose'));

        $dividend = $this->raw($summary, 'summaryDetail.dividendYield')
            ?? $this->raw($summary, 'summaryDetail.trailingAnnualDividendYield');

        $pe = $this->raw($summary, 'summaryDetail.trailingPE');
        $revenueGrowth = $this->raw($summary, 'financialData.revenueGrowth');

        return new StockSnapshot(
            ticker: $ticker,
            name: Arr::get($chart['meta'], 'longName') ?? Arr::get($chart['meta'], 'shortName'),
            sector: Arr::get($summary, 'summaryProfile.sector') ?: null,
            description: Arr::get($summary, 'summaryProfile.longBusinessSummary') ?: null,
            price: $price,
            previousClose: $previousClose,
            marketCap: $this->raw($summary, 'summaryDetail.marketCap') ?? $this->raw($summary, 'defaultKeyStatistics.marketCap'),
            peRatio: $pe === null || $pe <= 0 ? null : $pe,
            dividendYield: $dividend !== null ? $dividend * 100 : ($price !== null ? 0.0 : null),
            revenueGrowth: $revenueGrowth === null ? null : $revenueGrowth * 100,
            dataDate: $lastDate ? CarbonImmutable::parse($lastDate) : null,
        );
    }

    public function history(string $ticker, CarbonInterface $from): array
    {
        $closes = $this->chart(strtoupper($ticker))['closes'];
        $fromDate = $from->toDateString();

        return array_filter($closes, fn (float $close, string $date) => $date >= $fromDate, ARRAY_FILTER_USE_BOTH);
    }

    public function index(string $symbol): ?IndexSnapshot
    {
        $chart = $this->chart($symbol, symbol: $symbol, range: '5d', allowMissing: true);

        if ($chart === null || $chart['closes'] === []) {
            return null;
        }

        $closes = $chart['closes'];
        $values = array_values($closes);
        $dates = array_keys($closes);

        return new IndexSnapshot(
            symbol: $symbol,
            value: $this->number(Arr::get($chart['meta'], 'regularMarketPrice')) ?? end($values),
            previousClose: count($values) >= 2 ? $values[count($values) - 2] : $this->number(Arr::get($chart['meta'], 'chartPreviousClose')),
            dataDate: CarbonImmutable::parse(end($dates)),
        );
    }

    /**
     * @return ($allowMissing is true ? array{meta: array<string, mixed>, closes: array<string, float>}|null : array{meta: array<string, mixed>, closes: array<string, float>})
     */
    private function chart(string $ticker, ?string $symbol = null, ?string $range = null, bool $allowMissing = false): ?array
    {
        $symbol ??= $ticker.'.JK';
        $range ??= config('stockdata.yahoo.history_range', '5y');
        $key = "{$symbol}|{$range}";

        if (isset($this->charts[$key])) {
            return $this->charts[$key];
        }

        $response = $this->get(self::CHART_URL.rawurlencode($symbol), ['range' => $range, 'interval' => '1d'], allowStatuses: $allowMissing ? [404] : []);

        if ($allowMissing && $response->status() === 404) {
            return null;
        }

        $result = $response->json('chart.result.0');

        if (! is_array($result) || ! isset($result['timestamp'], $result['indicators']['quote'][0]['close'])) {
            throw new StockDataUnavailableException("Yahoo returned no chart data for {$symbol}.");
        }

        $offset = (int) Arr::get($result, 'meta.gmtoffset', 25200);
        $closes = [];

        foreach ($result['timestamp'] as $i => $timestamp) {
            $close = $result['indicators']['quote'][0]['close'][$i] ?? null;

            if (is_numeric($close)) {
                $date = CarbonImmutable::createFromTimestampUTC((int) $timestamp + $offset)->toDateString();
                $closes[$date] = round((float) $close, 2);
            }
        }

        if ($closes === []) {
            throw new StockDataUnavailableException("Yahoo returned an empty price history for {$symbol}.");
        }

        ksort($closes);

        return $this->charts[$key] = ['meta' => $result['meta'] ?? [], 'closes' => $closes];
    }

    /**
     * @return array<string, mixed>
     */
    private function quoteSummary(string $ticker): array
    {
        $url = self::SUMMARY_URL.rawurlencode($ticker.'.JK');

        for ($attempt = 0; $attempt < 2; $attempt++) {
            $session = $this->session();
            $response = $this->get($url, [
                'modules' => 'summaryProfile,summaryDetail,defaultKeyStatistics,financialData',
                'crumb' => $session['crumb'],
            ], cookie: $session['cookie'], allowStatuses: $attempt === 0 ? [401] : []);

            if ($response->status() === 401) {
                // Stale crumb: drop the cached session and retry once.
                Cache::forget(self::SESSION_CACHE_KEY);

                continue;
            }

            $result = $response->json('quoteSummary.result.0');

            if (! is_array($result)) {
                throw new StockDataUnavailableException("Yahoo returned no summary data for {$ticker}.");
            }

            return $result;
        }

        throw new StockDataUnavailableException('Yahoo rejected the session crumb.');
    }

    /**
     * @return array{cookie: string, crumb: string}
     */
    private function session(): array
    {
        $cached = Cache::get(self::SESSION_CACHE_KEY);

        if (is_array($cached) && isset($cached['cookie'], $cached['crumb'])) {
            return $cached;
        }

        $cookieResponse = $this->get(self::COOKIE_URL, allowStatuses: [404]);
        $cookies = [];

        foreach ((array) ($cookieResponse->headers()['Set-Cookie'] ?? []) as $header) {
            $cookies[] = trim(explode(';', $header, 2)[0]);
        }

        $cookie = implode('; ', $cookies);
        $crumb = trim($this->get(self::CRUMB_URL, cookie: $cookie)->body());

        if ($crumb === '' || str_contains($crumb, '<') || str_contains($crumb, ' ')) {
            throw new StockDataUnavailableException('Yahoo did not return a usable crumb.');
        }

        $session = ['cookie' => $cookie, 'crumb' => $crumb];
        Cache::put(self::SESSION_CACHE_KEY, $session, now()->addHour());

        return $session;
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  list<int>  $allowStatuses  non-2xx statuses the caller handles itself
     */
    private function get(string $url, array $query = [], ?string $cookie = null, array $allowStatuses = []): Response
    {
        $this->throttle();

        $request = $this->request();

        if ($cookie) {
            $request = $request->withHeaders(['Cookie' => $cookie]);
        }

        try {
            $response = $request->get($url, $query);
        } catch (ConnectionException $e) {
            throw new StockDataUnavailableException('Could not reach Yahoo Finance: '.$e->getMessage(), previous: $e);
        }

        if (! $response->successful() && ! in_array($response->status(), $allowStatuses, true)) {
            throw new StockDataUnavailableException("Yahoo Finance responded with HTTP {$response->status()} for {$url}.");
        }

        return $response;
    }

    private function request(): PendingRequest
    {
        return Http::withUserAgent((string) config('stockdata.yahoo.user_agent'))
            ->timeout((int) config('stockdata.yahoo.timeout', 15))
            ->acceptJson();
    }

    private function throttle(): void
    {
        $delay = (int) config('stockdata.yahoo.throttle_ms', 1000);

        if ($delay > 0 && $this->lastRequestAt !== null) {
            $wait = $delay * 1000 - (int) ((microtime(true) - $this->lastRequestAt) * 1_000_000);

            if ($wait > 0) {
                usleep($wait);
            }
        }

        $this->lastRequestAt = microtime(true);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function raw(array $data, string $path): ?float
    {
        $value = Arr::get($data, $path);

        return $this->number(is_array($value) ? ($value['raw'] ?? null) : $value);
    }

    private function number(mixed $value): ?float
    {
        return is_numeric($value) ? (float) $value : null;
    }
}
