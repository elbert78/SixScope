<?php

namespace App\Livewire;

use App\Models\Stock;
use App\Models\StockPrice;
use App\Services\MarketData\PriceHistoryService;
use App\Support\ChartPalette;
use App\Support\PriceRange;
use App\Support\RatioCatalog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

class Compare extends Component
{
    public const MAX_STOCKS = 5;

    /** Comma-separated tickers; kept normalised (uppercase, unique, known, max 5). */
    #[Url(except: '')]
    public string $symbols = '';

    public string $search = '';

    #[Locked]
    public string $range = PriceRange::DEFAULT;

    /** @var list<string> */
    public array $ignored = [];

    public int $overflow = 0;

    public function mount(): void
    {
        $requested = collect(explode(',', $this->symbols))
            ->map(fn (string $symbol) => strtoupper(trim($symbol)))
            ->filter()
            ->unique()
            ->values();

        $known = Stock::active()->whereIn('ticker', $requested)->pluck('ticker');
        $valid = $requested->filter(fn ($ticker) => $known->contains($ticker))->values();

        $this->ignored = $requested->diff($valid)->values()->all();
        $this->overflow = max(0, $valid->count() - self::MAX_STOCKS);
        $this->symbols = $valid->take(self::MAX_STOCKS)->implode(',');
    }

    /** @return list<string> */
    protected function tickers(): array
    {
        return array_values(array_filter(explode(',', $this->symbols)));
    }

    public function add(string $ticker): void
    {
        $ticker = strtoupper(trim($ticker));
        $tickers = $this->tickers();

        if (count($tickers) >= self::MAX_STOCKS || in_array($ticker, $tickers, true) || ! Stock::active()->where('ticker', $ticker)->exists()) {
            return;
        }

        $this->symbols = implode(',', [...$tickers, $ticker]);
        $this->search = '';
        $this->refreshChart();
    }

    public function remove(string $ticker): void
    {
        $this->symbols = implode(',', array_diff($this->tickers(), [strtoupper($ticker)]));
        $this->refreshChart();
    }

    public function setRange(string $range): void
    {
        if (! PriceRange::isValid($range)) {
            return;
        }

        $this->range = $range;
        $this->refreshChart();
    }

    protected function refreshChart(): void
    {
        $this->ignored = [];
        $this->overflow = 0;
        $this->dispatch('chart-data', chart: $this->chartData($this->selectedStocks())['payload']);
    }

    /** @return Collection<int, Stock> in selection order */
    protected function selectedStocks(): Collection
    {
        $tickers = $this->tickers();
        $stocks = Stock::active()->with(['ratios', 'quote'])->whereIn('ticker', $tickers)->get()->keyBy('ticker');

        return collect($tickers)->map(fn ($ticker) => $stocks->get($ticker))->filter()->values();
    }

    /**
     * Normalised performance (CMP-3): each stock rebased to 100 at its first close inside the range.
     *
     * @param  Collection<int, Stock>  $stocks
     * @return array{availability: array<string, bool>, active: ?string, payload: array<string, mixed>, withoutHistory: list<string>}
     */
    protected function chartData(Collection $stocks): array
    {
        app(PriceHistoryService::class)->ensureMany($stocks);

        $bounds = StockPrice::whereIn('stock_id', $stocks->pluck('id'))
            ->selectRaw('stock_id, MIN(date) as oldest, MAX(date) as latest')
            ->groupBy('stock_id')
            ->get()
            ->keyBy('stock_id');

        $withHistory = $stocks->filter(fn ($stock) => $bounds->has($stock->id))->values();
        $withoutHistory = $stocks->diff($withHistory)->pluck('ticker')->values()->all();

        // A range is available only if every stock with history reaches back far enough.
        $oldest = $withHistory->isEmpty() ? null : CarbonImmutable::parse($bounds->max('oldest'));
        $latest = $withHistory->isEmpty() ? null : CarbonImmutable::parse($bounds->max('latest'));
        $availability = PriceRange::availability($oldest, $latest);
        $requested = PriceRange::isValid($this->range) ? $this->range : PriceRange::DEFAULT;
        $active = PriceRange::resolve($requested, $availability);

        $series = [];

        // Series colours follow the selection order, so a stock keeps its colour (and matches its chip) even when another lacks history.
        $positions = $stocks->pluck('ticker')->flip();

        foreach ($withHistory as $stock) {
            $index = $positions[$stock->ticker];
            $query = $stock->prices()->orderBy('date');

            if ($active !== null) {
                $query->where('date', '>=', PriceRange::start($active, $latest)->toDateString());
            }

            $closes = $query->pluck('close', 'date')->mapWithKeys(fn ($close, $date) => [substr((string) $date, 0, 10) => (float) $close]);
            $base = $closes->first();

            if (! $base) {
                continue;
            }

            $series[] = [
                'label' => $stock->ticker,
                'color' => ChartPalette::SERIES[$index % count(ChartPalette::SERIES)],
                'returns' => $closes->map(fn ($close) => round($close / $base * 100, 2)),
            ];
        }

        $labels = collect($series)->flatMap(fn ($s) => $s['returns']->keys())->unique()->sort()->values();

        return [
            'availability' => $availability,
            'active' => $active,
            'withoutHistory' => $withoutHistory,
            'payload' => [
                'mode' => 'index',
                // Compare only offers daily-close ranges (1M-5Y); null means all stored history.
                'granularity' => 'daily',
                'range' => $active,
                'labels' => $labels->all(),
                'datasets' => array_map(fn ($s) => [
                    'label' => $s['label'],
                    'color' => $s['color'],
                    'data' => $labels->map(fn ($date) => $s['returns']->get($date))->all(),
                ], $series),
            ],
        ];
    }

    /**
     * Best Stock ticker(s) per comparison row (CMP-2): the highest change and, per Ratio, the best value in RatioCatalog.
     *
     * @param  Collection<int, Stock>  $stocks
     * @return array<string, list<string>>
     */
    protected function bestPerRow(Collection $stocks): array
    {
        $changes = $stocks
            ->mapWithKeys(fn ($stock) => [$stock->ticker => $stock->price_change_percent])
            ->filter(fn ($value) => $value !== null);

        $best = ['price_change_percent' => $changes->count() < 2 || $changes->unique()->count() === 1
            ? []
            : $changes->filter(fn ($value) => $value == $changes->max())->keys()->all()];

        foreach (RatioCatalog::keys() as $key) {
            $best[$key] = RatioCatalog::best($stocks, $key);
        }

        return $best;
    }

    public function render()
    {
        $stocks = $this->selectedStocks();
        $selected = $stocks->pluck('ticker')->all();

        $results = trim($this->search) === '' || count($selected) >= self::MAX_STOCKS
            ? collect()
            : Stock::active()->search($this->search)->whereNotIn('ticker', $selected)->orderBy('ticker')->limit(8)->get();

        return view('livewire.compare', [
            'stocks' => $stocks,
            'results' => $results,
            'chart' => $this->chartData($stocks),
            'best' => $this->bestPerRow($stocks),
            'isFull' => count($selected) >= self::MAX_STOCKS,
        ])->layout('components.layouts.app', [
            'title' => __('compare.title'),
            'breadcrumbs' => [__('nav.groups.main'), __('compare.title')],
        ]);
    }
}
