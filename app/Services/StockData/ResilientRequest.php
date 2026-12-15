<?php

namespace App\Services\StockData;

use App\Support\Sleeper;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;

/**
 * Sends one HTTP request and retries it after HTTP 429, a 5xx response or a network error,
 * waiting config('stockdata.backoff_seconds') (1 min, 5 min, 15 min) between attempts.
 * When the last retry fails it gives up with a StockDataUnavailableException, so the caller keeps its old data.
 */
class ResilientRequest
{
    public function __construct(private readonly Sleeper $sleeper) {}

    /**
     * @param  Closure(): Response  $attempt
     * @param  list<int>  $allowStatuses  non-2xx statuses the caller handles itself
     * @param  list<int|float>|null  $backoffSeconds  retry delays, defaulting to config('stockdata.backoff_seconds')
     *
     * @throws StockDataUnavailableException
     */
    public function send(Closure $attempt, string $label, array $allowStatuses = [], ?array $backoffSeconds = null): Response
    {
        $delays = array_values($backoffSeconds ?? (array) config('stockdata.backoff_seconds', [60, 300, 900]));

        for ($try = 0; ; $try++) {
            $failure = null;

            try {
                $response = $attempt();

                if ($response->successful() || in_array($response->status(), $allowStatuses, true)) {
                    return $response;
                }

                $status = $response->status();

                if ($status !== 429 && $status < 500) {
                    throw new StockDataUnavailableException("{$label} responded with HTTP {$status}.");
                }

                $failure = "{$label} responded with HTTP {$status}.";
            } catch (ConnectionException $e) {
                $failure = "Could not reach {$label}: {$e->getMessage()}";
            }

            if (! array_key_exists($try, $delays)) {
                throw new StockDataUnavailableException($failure.' Gave up after '.count($delays).' retries.');
            }

            $this->sleeper->sleep((float) $delays[$try]);
        }
    }
}
