<?php

namespace App\Services\StockData;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Deterministic, offline provider. Everything is derived from crc32 of the ticker,
 * so the same ticker always yields the same price, Indicators and history shape.
 */
class DemoStockDataProvider implements StockDataProvider
{
    private const HISTORY_YEARS = 5;

    /** Stocks whose P/E is Missing (loss-making). */
    private const MISSING_PE = ['GOTO', 'BUMI', 'DEWA'];

    private const MISSING_REVENUE_GROWTH = ['WIFI'];

    /** Stocks that pay no dividend: yield is 0, not Missing. */
    private const NO_DIVIDEND = ['GOTO', 'AMMN', 'BUMI', 'CUAN', 'DEWA', 'MBMA', 'MDKA', 'WIFI', 'EMTK'];

    public function quote(string $ticker): StockSnapshot
    {
        $ticker = strtoupper($ticker);
        $price = $this->price($ticker);
        $dates = $this->tradingDates(null);
        $dataDate = $dates[0] ?? CarbonImmutable::today();
        $meta = config("universe.tickers.{$ticker}", []);

        return new StockSnapshot(
            ticker: $ticker,
            name: $meta['name'] ?? $ticker,
            sector: $meta['sector'] ?? null,
            description: ($meta['name'] ?? $ticker).' is a company listed on the Indonesia Stock Exchange (demo data, not real).',
            price: $price,
            previousClose: $this->closeAt($ticker, 1),
            marketCap: round($this->logUniform($ticker, 'cap', 5e12, 1300e12), -9),
            peRatio: in_array($ticker, self::MISSING_PE, true) ? null : round(4 + $this->unit($ticker, 'pe') * 31, 2),
            dividendYield: $this->dividendYield($ticker),
            revenueGrowth: in_array($ticker, self::MISSING_REVENUE_GROWTH, true) ? null : round(-20 + $this->unit($ticker, 'rg') * 65, 2),
            dataDate: $dataDate,
        );
    }

    public function history(string $ticker, CarbonInterface $from): array
    {
        $ticker = strtoupper($ticker);
        $series = [];

        foreach ($this->tradingDates($from) as $offset => $date) {
            $series[$date->toDateString()] = $this->closeAt($ticker, $offset);
        }

        return array_reverse($series, true);
    }

    public function index(string $symbol): ?IndexSnapshot
    {
        if (! array_key_exists($symbol, config('universe.indices', []))) {
            return null;
        }

        $base = $symbol === '^JKSE' ? 7200.0 : 820.0;
        $value = round($base * (0.9 + $this->unit($symbol, 'idx') * 0.2), 2);
        $previous = round($value * (1 + ($this->unit($symbol, 'idxprev') - 0.5) * 0.03), 2);

        return new IndexSnapshot($symbol, $value, $previous, $this->tradingDates(null)[0] ?? CarbonImmutable::today());
    }

    private function price(string $ticker): float
    {
        return (float) max(1, round($this->logUniform($ticker, 'price', 50, 40000)));
    }

    private function dividendYield(string $ticker): float
    {
        if (in_array($ticker, self::NO_DIVIDEND, true) || $this->unit($ticker, 'dy0') < 0.1) {
            return 0.0;
        }

        return round($this->unit($ticker, 'dy') * 9, 2);
    }

    /**
     * Close $offset trading days before the latest one (offset 0 = latest = price).
     * Walks backwards from today's price with deterministic daily returns, so the
     * series always ends at the current price.
     */
    private function closeAt(string $ticker, int $offset): float
    {
        static $cache = [];

        if (! isset($cache[$ticker])) {
            $cache[$ticker] = [$this->price($ticker)];
        }

        $closes = &$cache[$ticker];

        while (count($closes) <= $offset) {
            $k = count($closes);
            $return = ($this->unit($ticker, "r{$k}") + $this->unit($ticker, "s{$k}") + $this->unit($ticker, "t{$k}") - 1.5) * 0.036;
            $closes[] = (float) max(1, round($closes[$k - 1] / exp($return)));
        }

        return $closes[$offset];
    }

    /**
     * Weekdays newest first, keyed by trading-day offset, down to $from (or 5 years).
     *
     * @return array<int, CarbonImmutable>
     */
    private function tradingDates(?CarbonInterface $from): array
    {
        $latest = CarbonImmutable::parse(CarbonImmutable::now('Asia/Jakarta')->toDateString());

        while ($latest->isWeekend()) {
            $latest = $latest->subDay();
        }

        $floor = $latest->subYears(self::HISTORY_YEARS);
        $limit = $from === null ? $latest : CarbonImmutable::parse($from->toDateString());
        $limit = $from === null ? $latest : ($limit->greaterThan($floor) ? $limit : $floor);

        $dates = [];
        $day = $latest;
        $offset = 0;

        while ($day->greaterThanOrEqualTo($limit)) {
            if (! $day->isWeekend()) {
                $dates[$offset++] = $day;
            }
            $day = $day->subDay();
        }

        return $dates;
    }

    private function unit(string $ticker, string $salt): float
    {
        return crc32("{$ticker}|{$salt}") / 4294967295;
    }

    private function logUniform(string $ticker, string $salt, float $min, float $max): float
    {
        return exp(log($min) + $this->unit($ticker, $salt) * (log($max) - log($min)));
    }
}
