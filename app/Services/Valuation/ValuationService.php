<?php

namespace App\Services\Valuation;

use App\Models\FinancialStatement;
use App\Models\RatioSnapshot;
use App\Models\Stock;
use App\Models\StockPrice;
use App\Models\StockRatio;
use App\Services\MarketData\PriceHistoryService;
use App\Services\MarketData\TradingCalendar;
use Carbon\CarbonImmutable;

/**
 * The Valuation tab (STK-5, STK-6): for P/E, PBV, P/S, ROE and Dividend Yield, a stock's value against its Peer Group
 * and against its own history. One call costs a handful of queries (peer count, peers, snapshots, closes, statements).
 *
 * Decisions the PRD left open: the Peer Group for the percentile and median excludes the stock itself, while the
 * "5 stocks in the industry" test counts it; the view decides when history is sufficient to draw a band.
 */
class ValuationService
{
    /** Valued Ratios and what "better" means for each. */
    public const METRICS = [
        'pe' => 'lower_is_better',
        'pbv' => 'lower_is_better',
        'ps' => 'lower_is_better',
        'roe' => 'higher_is_better',
        'dividend_yield' => 'higher_is_better',
    ];

    /** An industry needs this many active stocks to be a Peer Group on its own; otherwise the sector is used. */
    public const MIN_INDUSTRY_STOCKS = 5;

    /** P/E history reaches back 4 years of closes, PBV history 5 quarters, snapshots 5 years. */
    private const PE_YEARS = 4;

    private const PBV_MONTHS = 15;

    private const SNAPSHOT_YEARS = 5;

    public function __construct(
        private readonly TradingCalendar $calendar,
        private readonly PriceHistoryService $history,
    ) {}

    /**
     * The Peer Group of a stock: its industry when it has at least 5 active stocks, else its sector, else none.
     *
     * @return array{scope: 'industry'|'sector'|null, label: string|null}
     */
    public function peerGroup(Stock $stock): array
    {
        if ($stock->industry !== null && $stock->industry !== ''
            && Stock::active()->where('industry', $stock->industry)->count() >= self::MIN_INDUSTRY_STOCKS) {
            return ['scope' => 'industry', 'label' => $stock->industry];
        }

        if ($stock->sector !== null && $stock->sector !== '') {
            return ['scope' => 'sector', 'label' => $stock->sector];
        }

        return ['scope' => null, 'label' => null];
    }

    /**
     * Valuation of every metric in METRICS, keyed by metric.
     *
     * `percentile` is the share of peers (0-100) with a lower value, `percent_higher` the share with a higher value:
     * "PBV 1.2x. Lower than {percent_higher}% of {peer_label} ({peer_count} stocks)" for a lower_is_better metric,
     * "ROE 18%. Higher than {percentile}% of ..." for a higher_is_better one. Both are null when the stock's value is
     * Missing or there are no peers. `history` is null when no points exist.
     *
     * @return array<string, array{
     *     metric: string,
     *     value: float|null,
     *     direction: 'lower_is_better'|'higher_is_better',
     *     peer_scope: 'industry'|'sector'|null,
     *     peer_label: string|null,
     *     peer_count: int,
     *     peer_median: float|null,
     *     percentile: float|null,
     *     percent_higher: float|null,
     *     history: array{min: float, max: float, median: float, current: float|null, years: float, points: int, from: string, to: string}|null
     * }>
     */
    public function forStock(Stock $stock): array
    {
        $ratios = $stock->ratios;
        $group = $this->peerGroup($stock);
        $peers = $this->peerValues($stock, $group);
        $history = $this->histories($stock, $ratios);
        $result = [];

        foreach (self::METRICS as $metric => $direction) {
            $value = $ratios?->{$metric};
            $values = $peers[$metric];

            $result[$metric] = [
                'metric' => $metric,
                'value' => $value,
                'direction' => $direction,
                'peer_scope' => $group['scope'],
                'peer_label' => $group['label'],
                'peer_count' => count($values),
                'peer_median' => $this->median($values),
                'percentile' => $value === null || $values === [] ? null : $this->share($values, fn (float $peer): bool => $peer < $value),
                'percent_higher' => $value === null || $values === [] ? null : $this->share($values, fn (float $peer): bool => $peer > $value),
                'history' => $this->band($history[$metric] ?? [], $value),
            ];
        }

        return $result;
    }

    /**
     * Non-Missing values of the active peers, per metric.
     *
     * @param  array{scope: string|null, label: string|null}  $group
     * @return array<string, list<float>>
     */
    private function peerValues(Stock $stock, array $group): array
    {
        $values = array_fill_keys(array_keys(self::METRICS), []);

        if ($group['scope'] === null) {
            return $values;
        }

        $rows = StockRatio::query()
            ->join('stocks', 'stocks.id', '=', 'stock_ratios.stock_id')
            ->where('stocks.is_active', true)
            ->where("stocks.{$group['scope']}", $group['label'])
            ->where('stocks.id', '!=', $stock->id)
            ->get(array_map(fn (string $metric): string => "stock_ratios.{$metric}", array_keys(self::METRICS)));

        foreach ($rows as $row) {
            foreach (array_keys(self::METRICS) as $metric) {
                if ($row->{$metric} !== null) {
                    $values[$metric][] = (float) $row->{$metric};
                }
            }
        }

        return $values;
    }

    /**
     * Dated values per metric: derived P/E and PBV from closes and statements, overlaid with Ratio Snapshots.
     *
     * @return array<string, array<string, float>> metric => [date => value]
     */
    private function histories(Stock $stock, ?StockRatio $ratios): array
    {
        $today = $this->calendar->today();
        $series = array_fill_keys(array_keys(self::METRICS), []);
        $shares = $ratios?->shares_outstanding;

        if ($shares !== null && $shares > 0) {
            $series['pe'] = $this->derivedHistory($stock, 'annual', 'net_income', 'income', $today->subYears(self::PE_YEARS), $shares);
            $series['pbv'] = $this->derivedHistory($stock, 'quarterly', 'total_equity', 'balance', $today->subMonths(self::PBV_MONTHS), $shares);
        }

        $snapshots = RatioSnapshot::query()
            ->where('stock_id', $stock->id)
            ->where('date', '>=', $today->subYears(self::SNAPSHOT_YEARS)->toDateString())
            ->orderBy('date')
            ->get(['date', ...array_keys(self::METRICS)]);

        foreach ($snapshots as $snapshot) {
            foreach (array_keys(self::METRICS) as $metric) {
                if ($snapshot->{$metric} !== null) {
                    $series[$metric][$snapshot->date->toDateString()] = (float) $snapshot->{$metric};
                }
            }
        }

        foreach ($series as $metric => $points) {
            ksort($points);
            $series[$metric] = $points;
        }

        return $series;
    }

    /**
     * Daily close divided by the per-share statement value (item / shares outstanding) of the latest period ending
     * before that day. Days with no earlier period, or a non-positive per-share value, are Missing.
     *
     * @return array<string, float>
     */
    private function derivedHistory(Stock $stock, string $period, string $lineItem, string $statement, CarbonImmutable $from, float $shares): array
    {
        $periods = FinancialStatement::query()
            ->where('stock_id', $stock->id)->where('statement', $statement)->where('period', $period)->where('line_item', $lineItem)
            ->orderBy('period_end')
            ->get(['period_end', 'value'])
            ->map(fn (FinancialStatement $row): array => ['end' => $row->period_end->toDateString(), 'perShare' => $row->value / $shares])
            ->all();

        if ($periods === []) {
            return [];
        }

        $this->history->ensureDaily($stock);

        $closes = StockPrice::query()
            ->where('stock_id', $stock->id)->where('date', '>=', $from->toDateString())
            ->orderBy('date')
            ->get(['date', 'close']);

        $points = [];
        $index = -1;

        foreach ($closes as $bar) {
            $date = $bar->date->toDateString();

            while (isset($periods[$index + 1]) && $periods[$index + 1]['end'] < $date) {
                $index++;
            }

            if ($index >= 0 && $periods[$index]['perShare'] > 0) {
                $points[$date] = round($bar->close / $periods[$index]['perShare'], 4);
            }
        }

        return $points;
    }

    /**
     * @param  array<string, float>  $points
     * @return array{min: float, max: float, median: float, current: float|null, years: float, points: int, from: string, to: string}|null
     */
    private function band(array $points, ?float $current): ?array
    {
        if ($points === []) {
            return null;
        }

        $dates = array_keys($points);
        $values = array_values($points);
        $from = $dates[0];
        $to = $dates[count($dates) - 1];

        return [
            'min' => min($values),
            'max' => max($values),
            'median' => $this->median($values),
            'current' => $current,
            'years' => round(CarbonImmutable::parse($from)->diffInDays(CarbonImmutable::parse($to)) / 365.25, 1),
            'points' => count($values),
            'from' => $from,
            'to' => $to,
        ];
    }

    /**
     * @param  list<float>  $values
     */
    private function median(array $values): ?float
    {
        if ($values === []) {
            return null;
        }

        sort($values);
        $count = count($values);
        $middle = intdiv($count, 2);

        return $count % 2 === 1 ? $values[$middle] : ($values[$middle - 1] + $values[$middle]) / 2;
    }

    /**
     * @param  list<float>  $values
     * @param  callable(float): bool  $matches
     */
    private function share(array $values, callable $matches): float
    {
        return round(count(array_filter($values, $matches)) / count($values) * 100, 1);
    }
}
