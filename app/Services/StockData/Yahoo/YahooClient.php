<?php

namespace App\Services\StockData\Yahoo;

use App\Services\StockData\ResilientRequest;
use App\Services\StockData\StockDataUnavailableException;
use App\Support\Sleeper;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * The one shared HTTP client for Yahoo Finance (SRC-1): generic browser User-Agent, the cookie and crumb flow,
 * at least YAHOO_THROTTLE_MS between requests, a 15 s timeout, and backoff on HTTP 429 and 5xx.
 * IDX symbols are TICKER.JK; indices keep their ^SYMBOL.
 */
class YahooClient
{
    public const QUOTE_URL = 'https://query1.finance.yahoo.com/v7/finance/quote';

    public const CHART_URL = 'https://query1.finance.yahoo.com/v8/finance/chart/';

    private const COOKIE_URL = 'https://fc.yahoo.com';

    private const CRUMB_URL = 'https://query1.finance.yahoo.com/v1/test/getcrumb';

    private const SESSION_CACHE_KEY = 'stockdata.yahoo.session';

    private ?float $lastRequestAt = null;

    public function __construct(
        private readonly ResilientRequest $resilient,
        private readonly Sleeper $sleeper,
    ) {}

    /**
     * Maps an IDX ticker to its Yahoo symbol; index symbols ("^JKSE") are returned unchanged.
     */
    public static function symbol(string $ticker): string
    {
        $ticker = strtoupper($ticker);

        return str_starts_with($ticker, '^') || str_ends_with($ticker, '.JK') ? $ticker : $ticker.'.JK';
    }

    /**
     * The inverse of symbol().
     */
    public static function ticker(string $symbol): string
    {
        return preg_replace('/\.JK$/i', '', $symbol);
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  list<int>  $allowStatuses  non-2xx statuses the caller handles itself
     *
     * @throws StockDataUnavailableException
     */
    public function get(string $url, array $query = [], bool $withCrumb = false, array $allowStatuses = []): Response
    {
        for ($attempt = 0; $attempt < 2; $attempt++) {
            $session = $withCrumb ? $this->session() : null;
            $parameters = $session ? $query + ['crumb' => $session['crumb']] : $query;

            $response = $this->send(
                $url,
                $parameters,
                $session['cookie'] ?? null,
                $withCrumb && $attempt === 0 ? [...$allowStatuses, 401] : $allowStatuses,
            );

            if ($withCrumb && $response->status() === 401 && ! in_array(401, $allowStatuses, true)) {
                // Stale crumb: drop the cached session and retry once.
                Cache::forget(self::SESSION_CACHE_KEY);

                continue;
            }

            return $response;
        }

        throw new StockDataUnavailableException('Yahoo rejected the session crumb.');
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  list<int>  $allowStatuses
     */
    private function send(string $url, array $query, ?string $cookie, array $allowStatuses): Response
    {
        return $this->resilient->send(function () use ($url, $query, $cookie): Response {
            $this->throttle();

            $request = $this->request();

            if ($cookie) {
                $request = $request->withHeaders(['Cookie' => $cookie]);
            }

            return $request->get($url, $query);
        }, 'Yahoo Finance', $allowStatuses);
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

        $cookieResponse = $this->send(self::COOKIE_URL, [], null, [404]);
        $cookies = [];

        foreach ((array) ($cookieResponse->headers()['Set-Cookie'] ?? []) as $header) {
            $cookies[] = trim(explode(';', $header, 2)[0]);
        }

        $cookie = implode('; ', $cookies);
        $crumb = trim($this->send(self::CRUMB_URL, [], $cookie, [])->body());

        if ($crumb === '' || str_contains($crumb, '<') || str_contains($crumb, ' ')) {
            throw new StockDataUnavailableException('Yahoo did not return a usable crumb.');
        }

        $session = ['cookie' => $cookie, 'crumb' => $crumb];
        Cache::put(self::SESSION_CACHE_KEY, $session, now()->addHour());

        return $session;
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
            $wait = $delay / 1000 - (microtime(true) - $this->lastRequestAt);

            if ($wait > 0) {
                $this->sleeper->sleep($wait);
            }
        }

        $this->lastRequestAt = microtime(true);
    }
}
