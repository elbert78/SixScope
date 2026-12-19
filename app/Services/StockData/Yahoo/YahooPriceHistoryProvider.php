<?php

namespace App\Services\StockData\Yahoo;

use App\Services\StockData\DailyBar;
use App\Services\StockData\IntradaySeries;
use App\Services\StockData\PriceHistory;
use App\Services\StockData\PriceHistoryProvider;
use App\Services\StockData\StockDataUnavailableException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;

class YahooPriceHistoryProvider implements PriceHistoryProvider
{
    public function __construct(private readonly YahooClient $client) {}

    public function daily(string $symbol, string $range): ?PriceHistory
    {
        $response = $this->client->get(
            YahooClient::CHART_URL.rawurlencode(YahooClient::symbol($symbol)),
            ['range' => $range, 'interval' => '1d', 'events' => 'div,split'],
            allowStatuses: [404],
        );

        if ($response->status() === 404) {
            return null;
        }

        $result = $response->json('chart.result.0');

        if (! is_array($result)) {
            throw new StockDataUnavailableException("Yahoo returned no chart data for {$symbol}.");
        }

        $offset = (int) Arr::get($result, 'meta.gmtoffset', 25200);
        $quote = Arr::get($result, 'indicators.quote.0', []);
        $bars = [];

        foreach ((array) ($result['timestamp'] ?? []) as $i => $timestamp) {
            $close = $quote['close'][$i] ?? null;

            if (! is_numeric($close)) {
                continue;
            }

            $date = $this->date((int) $timestamp, $offset);
            $volume = $quote['volume'][$i] ?? null;

            $bars[$date] = new DailyBar(
                date: $date,
                open: $this->price($quote['open'][$i] ?? null),
                high: $this->price($quote['high'][$i] ?? null),
                low: $this->price($quote['low'][$i] ?? null),
                close: round((float) $close, 2),
                volume: is_numeric($volume) ? (int) $volume : null,
            );
        }

        ksort($bars);

        $dividends = [];

        foreach ((array) Arr::get($result, 'events.dividends', []) as $timestamp => $event) {
            if (is_numeric($event['amount'] ?? null)) {
                $dividends[$this->date((int) ($event['date'] ?? $timestamp), $offset)] = (float) $event['amount'];
            }
        }

        $splits = [];

        foreach ((array) Arr::get($result, 'events.splits', []) as $timestamp => $event) {
            $ratio = $event['splitRatio'] ?? (isset($event['numerator'], $event['denominator']) ? "{$event['numerator']}:{$event['denominator']}" : null);

            if ($ratio !== null) {
                $splits[$this->date((int) ($event['date'] ?? $timestamp), $offset)] = (string) $ratio;
            }
        }

        return new PriceHistory(array_values($bars), $dividends, $splits);
    }

    public function intraday(string $symbol, string $range): ?IntradaySeries
    {
        $response = $this->client->get(
            YahooClient::CHART_URL.rawurlencode(YahooClient::symbol($symbol)),
            ['range' => $range, 'interval' => '5m'],
            allowStatuses: [404],
        );

        if ($response->status() === 404) {
            return null;
        }

        $result = $response->json('chart.result.0');

        if (! is_array($result)) {
            throw new StockDataUnavailableException("Yahoo returned no chart data for {$symbol}.");
        }

        $closes = Arr::get($result, 'indicators.quote.0.close', []);
        $points = [];

        foreach ((array) ($result['timestamp'] ?? []) as $i => $timestamp) {
            $close = $closes[$i] ?? null;

            if (is_numeric($timestamp) && is_numeric($close)) {
                $points[(int) $timestamp] = round((float) $close, 2);
            }
        }

        ksort($points);

        return new IntradaySeries($points);
    }

    private function date(int $timestamp, int $offset): string
    {
        return CarbonImmutable::createFromTimestampUTC($timestamp + $offset)->toDateString();
    }

    private function price(mixed $value): ?float
    {
        return is_numeric($value) ? round((float) $value, 2) : null;
    }
}
