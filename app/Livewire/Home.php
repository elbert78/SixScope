<?php

namespace App\Livewire;

use App\Enums\CorporateEventType;
use App\Models\CorporateEvent;
use App\Models\MarketIndex;
use App\Models\Stock;
use App\Models\TradingDay;
use App\Services\MarketData\TradingCalendar;
use App\Services\Markets\MarketOverviewService;
use App\Services\News\NewsQuery;
use App\Services\Portfolio\PortfolioCalculator;
use App\Support\HeatmapColour;
use App\Support\StockScreen;
use App\Support\Treemap;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * The Overview page (OV-1, OV-2): a grid of cards. Only built features get a card; later phases add theirs to the view.
 */
class Home extends Component
{
    public const MOVERS = 5;

    public const WATCHLIST_LIMIT = 8;

    /** Days ahead covered by the Upcoming card (today through today + 7). */
    public const UPCOMING_DAYS = 7;

    public const UPCOMING_LIMIT = 10;

    public const NEWS_LIMIT = 3;

    /** Sectors drawn on the Overview heatmap (the largest by market cap). */
    public const HEATMAP_SECTORS = 12;

    /** The Overview heatmap is a squarified treemap in a 10:3 box of these units; the view draws it in percentages. */
    public const MAP_WIDTH = 300.0;

    public const MAP_HEIGHT = 90.0;

    /** Latest stored daily closes drawn in a sparkline (KPI cards and watchlist rows). */
    public const SPARKLINE_POINTS = 30;

    /**
     * Advancers, decliners and unchanged across active stocks that have a price and a previous close.
     *
     * @return array{advancers: int, decliners: int, unchanged: int, total: int}
     */
    protected function breadth(): array
    {
        $row = Stock::query()->active()
            ->whereNotNull('price')->whereNotNull('previous_close')
            ->selectRaw('COALESCE(SUM(CASE WHEN price > previous_close THEN 1 ELSE 0 END), 0) as advancers')
            ->selectRaw('COALESCE(SUM(CASE WHEN price < previous_close THEN 1 ELSE 0 END), 0) as decliners')
            ->selectRaw('COALESCE(SUM(CASE WHEN price = previous_close THEN 1 ELSE 0 END), 0) as unchanged')
            ->first();

        $counts = [
            'advancers' => (int) $row->advancers,
            'decliners' => (int) $row->decliners,
            'unchanged' => (int) $row->unchanged,
        ];

        return $counts + ['total' => array_sum($counts)];
    }

    /**
     * Top gainers, top losers and most active by traded value, active stocks only.
     *
     * @return array{gainers: Collection<int, Stock>, losers: Collection<int, Stock>, active: Collection<int, Stock>}
     */
    protected function movers(): array
    {
        $withChange = fn () => Stock::query()->active()
            ->whereNotNull('price')
            ->whereNotNull('previous_close')
            ->where('previous_close', '!=', 0);

        return [
            'gainers' => StockScreen::applySort($withChange()->whereColumn('price', '>', 'previous_close'), 'price_change_percent', 'desc')
                ->limit(self::MOVERS)->get(),
            'losers' => StockScreen::applySort($withChange()->whereColumn('price', '<', 'previous_close'), 'price_change_percent', 'asc')
                ->limit(self::MOVERS)->get(),
            'active' => Stock::query()->active()
                ->join('stock_quotes', 'stock_quotes.stock_id', '=', 'stocks.id')
                ->whereNotNull('stock_quotes.value')
                ->where('stock_quotes.value', '>', 0)
                ->orderByDesc('stock_quotes.value')
                ->orderBy('stocks.ticker')
                ->select('stocks.*', 'stock_quotes.value as traded_value')
                ->limit(self::MOVERS)->get(),
        ];
    }

    /**
     * Ex-dividend dates, earnings dates and IDX holidays from today through the next 7 days, soonest first (OV Upcoming card).
     *
     * @return Collection<int, array{date: CarbonInterface, type: string, ticker: ?string, amount: ?float}>
     */
    protected function upcoming(TradingCalendar $calendar): Collection
    {
        $from = $calendar->today()->toDateString();
        $to = $calendar->today()->addDays(self::UPCOMING_DAYS)->toDateString();

        $events = CorporateEvent::query()
            ->with('stock:id,ticker')
            ->whereIn('type', [CorporateEventType::Dividend->value, CorporateEventType::Earnings->value])
            ->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)
            ->whereHas('stock', fn ($query) => $query->active())
            ->get()
            ->map(fn (CorporateEvent $event): array => [
                'date' => $event->date, 'type' => $event->type->value, 'ticker' => $event->stock->ticker, 'amount' => $event->amount,
            ]);

        $holidays = TradingDay::query()
            ->where('is_trading_day', false)
            ->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)
            ->get()
            ->reject(fn (TradingDay $day): bool => $day->date->isWeekend())
            ->map(fn (TradingDay $day): array => ['date' => $day->date, 'type' => 'holiday', 'ticker' => null, 'amount' => null, 'reason' => $day->reason]);

        return $events->concat($holidays)
            ->sortBy([fn (array $a, array $b) => $a['date'] <=> $b['date'], fn (array $a, array $b) => strcmp((string) $a['ticker'], (string) $b['ticker'])])
            ->values();
    }

    /**
     * The largest sectors with their market cap weighted change, laid out as a treemap (area = market cap) for the compact heatmap.
     * Positions are percentages of the map; small tiles hide their labels (the accessible name always carries them).
     *
     * @return list<array{sector: string|null, market_cap: float, change: float|null, style: string, left: float, top: float, width: float, height: float, showName: bool, showChange: bool}>
     */
    protected function heatmap(MarketOverviewService $markets): array
    {
        $sectors = collect($markets->heatmap())
            ->filter(fn (array $sector): bool => $sector['market_cap'] > 0)
            ->take(self::HEATMAP_SECTORS)
            ->map(function (array $sector): array {
                $weighted = collect($sector['stocks'])->filter(fn (array $stock): bool => ($stock['market_cap'] ?? 0) > 0 && $stock['change_percent'] !== null);
                $weight = (float) $weighted->sum('market_cap');
                $change = $weight > 0 ? $weighted->sum(fn (array $stock): float => $stock['market_cap'] * $stock['change_percent']) / $weight : null;

                return [
                    'sector' => $sector['sector'],
                    'market_cap' => (float) $sector['market_cap'],
                    'change' => $change,
                    'style' => $this->tileStyle($change),
                ];
            })->values()->all();

        $rects = Treemap::layout(
            array_map(fn (array $sector, int $key): array => ['key' => $key, 'value' => $sector['market_cap']], $sectors, array_keys($sectors)),
            0, 0, self::MAP_WIDTH, self::MAP_HEIGHT,
        );

        return array_map(function (array $rect) use ($sectors): array {
            return $sectors[$rect['key']] + [
                'left' => $rect['x'] / self::MAP_WIDTH * 100,
                'top' => $rect['y'] / self::MAP_HEIGHT * 100,
                'width' => $rect['width'] / self::MAP_WIDTH * 100,
                'height' => $rect['height'] / self::MAP_HEIGHT * 100,
                'showName' => $rect['width'] >= 26 && $rect['height'] >= 12,
                'showChange' => $rect['width'] >= 20 && $rect['height'] >= 9,
            ];
        }, $rects);
    }

    /**
     * Tile colour from the change: positive or negative token mixed into the card surface, stronger for bigger moves.
     */
    protected function tileStyle(?float $change): string
    {
        return HeatmapColour::style($change);
    }

    /**
     * The latest stored daily closes of a stock or index, oldest first, for a sparkline. Reads the database only:
     * fewer than two closes means no sparkline is drawn.
     *
     * @return list<float>
     */
    protected function recentCloses(Stock|MarketIndex $subject): array
    {
        return $subject->prices()
            ->whereNotNull('close')
            ->orderByDesc('date')
            ->limit(self::SPARKLINE_POINTS)
            ->pluck('close')
            ->reverse()
            ->map(fn ($close): float => (float) $close)
            ->values()
            ->all();
    }

    public function render(TradingCalendar $calendar, MarketOverviewService $markets, NewsQuery $news, PortfolioCalculator $portfolios)
    {
        $indices = MarketIndex::query()
            ->whereNotNull('value')
            ->orderByRaw("CASE symbol WHEN '^JKSE' THEN 0 WHEN '^JKLQ45' THEN 1 ELSE 2 END")
            ->orderBy('symbol')
            ->get();

        $movers = $this->movers();
        $breadth = $this->breadth();
        $watchlist = Auth::user()->watchlistStocks()->orderBy('ticker')->limit(self::WATCHLIST_LIMIT)->get();

        return view('livewire.home', [
            'indices' => $indices,
            'chartIndex' => $indices->firstWhere('symbol', '^JKSE') ?? $indices->first(),
            'breadth' => $breadth,
            'movers' => $movers,
            'watchlist' => $watchlist,
            'indexCloses' => $indices->whereIn('symbol', ['^JKSE', '^JKLQ45'])->mapWithKeys(fn (MarketIndex $index): array => [$index->id => $this->recentCloses($index)])->all(),
            'watchlistCloses' => $watchlist->mapWithKeys(fn (Stock $stock): array => [$stock->id => $this->recentCloses($stock)])->all(),
            'upcoming' => $this->upcoming($calendar),
            'news' => $news->latest(self::NEWS_LIMIT, Auth::user()),
            'heatmap' => $this->heatmap($markets),
            'portfolioTotals' => Auth::user()->portfolios()->exists() ? $portfolios->totalsForUser(Auth::user()) : null,
            'stocksAsOf' => Stock::query()->active()->max('as_of'),
            'hasData' => $breadth['total'] > 0 || $indices->isNotEmpty(),
        ])->layout('components.layouts.app', [
            'title' => __('nav.items.overview'),
            'breadcrumbs' => [__('nav.groups.main'), __('nav.items.overview')],
        ]);
    }
}
