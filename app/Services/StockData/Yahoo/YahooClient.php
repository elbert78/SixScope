<?php

namespace App\Services\StockData\Yahoo;

use App\Services\StockData\ResilientRequest;
use App\Services\StockData\StockDataUnavailableException;
use App\Support\Sleeper;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * The one shared HTTP client for Yahoo Finance (SRC-1): generic browser User-Agent, the cookie and crumb flow,
 * a short pause between requests and short timeouts. It is called inside web requests, so it never sleeps through a
 * backoff: a failure (HTTP 429, 5xx, no network) throws at once and puts the client in a short cooldown during which
 * every call fails immediately, so a blocked network costs one timeout, not one per call. The last success and the
 * last error are remembered for the Admin sync page.
 * IDX symbols are TICKER.JK; indices keep their ^SYMBOL.
 */
class YahooClient
{
    public const CHART_URL = 'https://query1.finance.yahoo.com/v8/finance/chart/';

    private const COOKIE_URL = 'https://fc.yahoo.com';

    private const CRUMB_URL = 'https://query1.finance.yahoo.com/v1/test/getcrumb';

    private const SESSION_CACHE_KEY = 'stockdata.yahoo.session';

    private const COOLDOWN_KEY = 'stockdata.yahoo.cooldown';

    private const LAST_SUCCESS_KEY = 'stockdata.yahoo.last-success';

    private const LAST_ERROR_KEY = 'stockdata.yahoo.last-error';

    private const LAST_ERROR_AT_KEY = 'stockdata.yahoo.last-error-at';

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
        if (Cache::has(self::COOLDOWN_KEY)) {
            throw new StockDataUnavailableException('Yahoo Finance is in cooldown after a recent failure: '.Cache::get(self::LAST_ERROR_KEY, 'unknown error'));
        }

        try {
            $response = $this->attempt($url, $query, $withCrumb, $allowStatuses);
        } catch (StockDataUnavailableException $e) {
            Cache::forever(self::LAST_ERROR_KEY, $e->getMessage());
            Cache::forever(self::LAST_ERROR_AT_KEY, now()->getTimestamp());
            Cache::put(self::COOLDOWN_KEY, true, (int) config('stockdata.yahoo.cooldown_seconds', 60));

            throw $e;
        }

        Cache::forever(self::LAST_SUCCESS_KEY, now()->getTimestamp());

        return $response;
    }

    /**
     * What the Admin sync page shows about Yahoo.
     *
     * @return array{last_success_at: CarbonImmutable|null, last_error_at: CarbonImmutable|null, last_error: string|null}
     */
    public function status(): array
    {
        $success = Cache::get(self::LAST_SUCCESS_KEY);
        $failedAt = Cache::get(self::LAST_ERROR_AT_KEY);

        return [
            'last_success_at' => $success === null ? null : CarbonImmutable::createFromTimestamp((int) $success),
            'last_error_at' => $failedAt === null ? null : CarbonImmutable::createFromTimestamp((int) $failedAt),
            'last_error' => Cache::get(self::LAST_ERROR_KEY),
        ];
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  list<int>  $allowStatuses
     *
     * @throws StockDataUnavailableException
     */
    private function attempt(string $url, array $query, bool $withCrumb, array $allowStatuses): Response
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
        }, 'Yahoo Finance', $allowStatuses, backoffSeconds: (array) config('stockdata.yahoo.backoff_seconds', []));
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
            ->connectTimeout((int) config('stockdata.yahoo.connect_timeout', 3))
            ->timeout((int) config('stockdata.yahoo.timeout', 8));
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
