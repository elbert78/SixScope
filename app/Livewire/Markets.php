<?php

namespace App\Livewire;

use App\Models\MarketIndex;
use App\Models\Stock;
use App\Services\Markets\MarketOverviewService;
use App\Support\HeatmapColour;
use App\Support\Treemap;
use Illuminate\Support\Collection;
use Livewire\Component;

/**
 * The Markets page (MKT-1..4): index cards and chart, the sector heatmap, the sector table and the most active lists.
 */
class Markets extends Component
{
    /** The heatmap is laid out in a 2:1 box of this many units wide; the view draws it in percentages. */
    public const MAP_WIDTH = 200.0;

    public const MAP_HEIGHT = 100.0;

    /** Height of a sector's name strip, in map units. */
    public const SECTOR_HEADER = 4.0;

    /** Latest stored daily closes drawn in an index card's sparkline. */
    public const SPARKLINE_POINTS = 30;

    public string $chartSymbol = '^JKSE';

    public function selectIndex(string $symbol): void
    {
        if (MarketIndex::query()->where('symbol', $symbol)->exists()) {
            $this->chartSymbol = $symbol;
        }
    }

    /**
     * Sector rectangles with their stock tiles, as percentages. Stocks without a market cap cannot be sized and are
     * left out; they are counted in `excluded`. Sector rectangles are percentages of the map, tiles are percentages
     * of the sector's area below its name strip.
     *
     * @param  list<array{sector: string|null, market_cap: float, stocks: list<array{ticker: string, name: string, market_cap: float|null, change_percent: float|null}>}>  $heatmap
     * @param  array<string, float|null>  $sectorChanges
     * @return array{sectors: list<array<string, mixed>>, excluded: int}
     */
    public function buildHeatmap(array $heatmap, array $sectorChanges = []): array
    {
        $excluded = 0;
        $sized = [];

        foreach ($heatmap as $index => $sector) {
            $stocks = array_values(array_filter($sector['stocks'], fn (array $stock): bool => $stock['market_cap'] !== null && $stock['market_cap'] > 0));
            $excluded += count($sector['stocks']) - count($stocks);

            if ($stocks !== []) {
                $sized[$index] = ['sector' => $sector, 'stocks' => $stocks, 'total' => array_sum(array_column($stocks, 'market_cap'))];
            }
        }

        $rects = Treemap::layout(
            array_map(fn (array $row, int $index): array => ['key' => $index, 'value' => $row['total']], $sized, array_keys($sized)),
            0, 0, self::MAP_WIDTH, self::MAP_HEIGHT,
        );

        $sectors = [];

        foreach ($rects as $rect) {
            $row = $sized[$rect['key']];
            $name = $row['sector']['sector'];
            $hasHeader = $rect['width'] >= 14 && $rect['height'] >= 8;
            $header = $hasHeader ? self::SECTOR_HEADER : 0.0;
            $innerHeight = $rect['height'] - $header;

            $tiles = array_map(function (array $tile) use ($row, $rect, $innerHeight): array {
                $stock = $row['stocks'][$tile['key']];
                $width = $tile['width'] / $rect['width'] * 100;
                $height = $tile['height'] / $innerHeight * 100;

                return [
                    'ticker' => $stock['ticker'],
                    'name' => $stock['name'],
                    'market_cap' => $stock['market_cap'],
                    'change' => $stock['change_percent'],
                    'left' => $tile['x'] / $rect['width'] * 100,
                    'top' => $tile['y'] / $innerHeight * 100,
                    'width' => $width,
                    'height' => $height,
                    'showTicker' => $tile['width'] >= 7 && $tile['height'] >= 5,
                    'showChange' => $tile['width'] >= 9 && $tile['height'] >= 8,
                    'style' => $this->tileStyle($stock['change_percent']),
                ];
            }, Treemap::layout(
                array_map(fn (array $stock, int $key): array => ['key' => $key, 'value' => $stock['market_cap']], $row['stocks'], array_keys($row['stocks'])),
                0, 0, $rect['width'], $innerHeight,
            ));

            $sectors[] = [
                'name' => $name,
                'change' => $sectorChanges[(string) $name] ?? null,
                'left' => $rect['x'] / self::MAP_WIDTH * 100,
                'top' => $rect['y'] / self::MAP_HEIGHT * 100,
                'width' => $rect['width'] / self::MAP_WIDTH * 100,
                'height' => $rect['height'] / self::MAP_HEIGHT * 100,
                'headerPercent' => $hasHeader ? $header / $rect['height'] * 100 : 0.0,
                'tiles' => $tiles,
            ];
        }

        return ['sectors' => $sectors, 'excluded' => $excluded];
    }

    /**
     * Tile colour from the Price Change: positive and negative tokens mixed into the card surface, stronger for bigger moves.
     */
    public function tileStyle(?float $change): string
    {
        return HeatmapColour::style($change);
    }

    /**
     * The latest stored daily closes of an index, oldest first, for its card's sparkline. Reads the database only.
     *
     * @return list<float>
     */
    protected function recentCloses(MarketIndex $index): array
    {
        return $index->prices()
            ->whereNotNull('close')
            ->orderByDesc('date')
            ->limit(self::SPARKLINE_POINTS)
            ->pluck('close')
            ->reverse()
            ->map(fn ($close): float => (float) $close)
            ->values()
            ->all();
    }

    public function render(MarketOverviewService $markets)
    {
        $indices = MarketIndex::query()
            ->whereNotNull('value')
            ->orderByRaw("CASE symbol WHEN '^JKSE' THEN 0 WHEN '^JKLQ45' THEN 1 ELSE 2 END")
            ->orderBy('symbol')
            ->get();

        $sectorTable = $markets->sectorTable();
        $changes = [];

        foreach ($sectorTable as $row) {
            $changes[(string) $row['sector']] = $row['change_percent'];
        }

        /** @var Collection<int, MarketIndex> $cards */
        $cards = $indices->whereIn('symbol', ['^JKSE', '^JKLQ45'])->values();

        return view('livewire.markets', [
            'indices' => $cards,
            'indexCloses' => $cards->mapWithKeys(fn (MarketIndex $index): array => [$index->id => $this->recentCloses($index)])->all(),
            'stocksAsOf' => Stock::query()->active()->max('as_of'),
            'chartIndex' => $indices->firstWhere('symbol', $this->chartSymbol) ?? $indices->first(),
            'breadth' => $markets->breadth(),
            'heatmap' => $this->buildHeatmap($markets->heatmap(), $changes),
            'sectorTable' => $sectorTable,
            'mostActive' => $markets->mostActive(),
            'volumeSurge' => $markets->volumeSurge(),
        ])->layout('components.layouts.app', [
            'title' => __('nav.items.markets'),
            'breadcrumbs' => [__('nav.groups.main'), __('nav.items.markets')],
        ]);
    }
}
