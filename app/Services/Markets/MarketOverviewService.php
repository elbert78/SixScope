<?php

namespace App\Services\Markets;

use App\Models\Stock;
use Illuminate\Support\Collection;

/**
 * Data for the Markets page (MKT-2..4) and a Breadth count. Every list covers active stocks that have a Quote.
 * Change % is (price - previous close) / previous close x 100 from the Quote, or null when there is no previous close.
 * A sector name of null means the stock has no sector; the UI labels it.
 */
class MarketOverviewService
{
    /**
     * MKT-2: sectors with their stocks, sectors by total market cap (largest first), stocks by market cap.
     * market_cap is null when unknown: the UI cannot size such a tile, and the sector total ignores it.
     *
     * @return list<array{sector: string|null, market_cap: float, stocks: list<array{ticker: string, name: string, market_cap: float|null, change_percent: float|null}>}>
     */
    public function heatmap(): array
    {
        return $this->rows()
            ->groupBy(fn (array $row): string => (string) $row['sector'])
            ->map(function (Collection $rows): array {
                $stocks = $rows->sortByDesc(fn (array $row): float => $row['market_cap'] ?? 0)->values();

                return [
                    'sector' => $rows->first()['sector'],
                    'market_cap' => (float) $stocks->sum(fn (array $row): float => $row['market_cap'] ?? 0),
                    'stocks' => $stocks->map(fn (array $row): array => [
                        'ticker' => $row['ticker'],
                        'name' => $row['name'],
                        'market_cap' => $row['market_cap'],
                        'change_percent' => $row['change_percent'],
                    ])->all(),
                ];
            })
            ->sortByDesc('market_cap')->values()->all();
    }

    /**
     * MKT-3: per sector, largest market cap first. change_percent is weighted by market cap over the stocks that have
     * both a market cap and a change (null if none). Median P/E and PBV skip Missing values (null if none).
     *
     * @return list<array{sector: string|null, stocks: int, market_cap: float, change_percent: float|null, advancers: int, decliners: int, unchanged: int, median_pe: float|null, median_pbv: float|null}>
     */
    public function sectorTable(): array
    {
        $ratios = Stock::query()->active()->whereHas('quote')->with('ratios:stock_id,pe,pbv')->get()->keyBy('id');

        return $this->rows()
            ->groupBy(fn (array $row): string => (string) $row['sector'])
            ->map(function (Collection $rows) use ($ratios): array {
                $weighted = $rows->filter(fn (array $row): bool => $row['market_cap'] !== null && $row['market_cap'] > 0 && $row['change_percent'] !== null);
                $weight = $weighted->sum('market_cap');
                $changes = $rows->pluck('change_percent')->filter(fn ($change): bool => $change !== null);

                return [
                    'sector' => $rows->first()['sector'],
                    'stocks' => $rows->count(),
                    'market_cap' => (float) $rows->sum(fn (array $row): float => $row['market_cap'] ?? 0),
                    'change_percent' => $weight > 0 ? $weighted->sum(fn (array $row): float => $row['market_cap'] * $row['change_percent']) / $weight : null,
                    'advancers' => $changes->filter(fn (float $change): bool => $change > 0)->count(),
                    'decliners' => $changes->filter(fn (float $change): bool => $change < 0)->count(),
                    'unchanged' => $changes->filter(fn (float $change): bool => $change == 0.0)->count(),
                    'median_pe' => $this->median($rows->map(fn (array $row): ?float => $ratios[$row['id']]->ratios?->pe)),
                    'median_pbv' => $this->median($rows->map(fn (array $row): ?float => $ratios[$row['id']]->ratios?->pbv)),
                ];
            })
            ->sortByDesc('market_cap')->values()->all();
    }

    /**
     * MKT-4: top stocks by traded value today (Quote value), largest first.
     *
     * @return list<array{ticker: string, name: string, price: float, change_percent: float|null, volume: int|null, value: float}>
     */
    public function mostActive(int $limit = 10): array
    {
        return $this->rows()
            ->filter(fn (array $row): bool => $row['value'] !== null && $row['value'] > 0)
            ->sortByDesc('value')->take($limit)
            ->map(fn (array $row): array => [
                'ticker' => $row['ticker'],
                'name' => $row['name'],
                'price' => $row['price'],
                'change_percent' => $row['change_percent'],
                'volume' => $row['volume'],
                'value' => $row['value'],
            ])->values()->all();
    }

    /**
     * MKT-4: top stocks by today's volume divided by the 3-month average volume (stock_ratios.avg_volume_3m), largest first.
     * Stocks with no average volume or no volume are skipped.
     *
     * @return list<array{ticker: string, name: string, price: float, change_percent: float|null, volume: int, average_volume: int, multiple: float}>
     */
    public function volumeSurge(int $limit = 10): array
    {
        $averages = Stock::query()->active()->whereHas('quote')->with('ratios:stock_id,avg_volume_3m')->get()
            ->mapWithKeys(fn (Stock $stock): array => [$stock->id => $stock->ratios?->avg_volume_3m]);

        return $this->rows()
            ->filter(fn (array $row): bool => $row['volume'] !== null && ($averages[$row['id']] ?? 0) > 0)
            ->map(fn (array $row): array => [
                'ticker' => $row['ticker'],
                'name' => $row['name'],
                'price' => $row['price'],
                'change_percent' => $row['change_percent'],
                'volume' => $row['volume'],
                'average_volume' => $averages[$row['id']],
                'multiple' => $row['volume'] / (float) $averages[$row['id']],
            ])
            ->sortByDesc('multiple')->take($limit)->values()->all();
    }

    /**
     * Advancers (Price Change above zero), Decliners (below) and Unchanged among active stocks with a Quote and a previous close.
     * The Overview page has its own copy of this count; this one is for the Markets page.
     *
     * @return array{advancers: int, decliners: int, unchanged: int, total: int}
     */
    public function breadth(): array
    {
        $changes = $this->rows()->pluck('change_percent')->filter(fn ($change): bool => $change !== null);
        $counts = [
            'advancers' => $changes->filter(fn (float $change): bool => $change > 0)->count(),
            'decliners' => $changes->filter(fn (float $change): bool => $change < 0)->count(),
            'unchanged' => $changes->filter(fn (float $change): bool => $change == 0.0)->count(),
        ];

        return $counts + ['total' => array_sum($counts)];
    }

    /**
     * @return Collection<int, array{id: int, ticker: string, name: string, sector: string|null, market_cap: float|null, price: float, change_percent: float|null, volume: int|null, value: float|null}>
     */
    private function rows(): Collection
    {
        return Stock::query()->active()->whereHas('quote')->with('quote')->orderBy('ticker')->get()
            ->map(fn (Stock $stock): array => [
                'id' => $stock->id,
                'ticker' => $stock->ticker,
                'name' => $stock->name,
                'sector' => $stock->sector,
                'market_cap' => $stock->market_cap,
                'price' => $stock->quote->price,
                'change_percent' => $stock->quote->previous_close ? ($stock->quote->price - $stock->quote->previous_close) / $stock->quote->previous_close * 100 : null,
                'volume' => $stock->quote->volume,
                'value' => $stock->quote->value,
            ]);
    }

    /**
     * @param  Collection<int, float|null>  $values
     */
    private function median(Collection $values): ?float
    {
        $sorted = $values->filter(fn ($value): bool => $value !== null)->sort()->values();
        $count = $sorted->count();

        if ($count === 0) {
            return null;
        }

        $middle = intdiv($count, 2);

        return $count % 2 === 1 ? (float) $sorted[$middle] : ((float) $sorted[$middle - 1] + (float) $sorted[$middle]) / 2;
    }
}
