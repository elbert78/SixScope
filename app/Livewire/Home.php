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
use App\Support\StockScreen;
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

    public const NEWS_LIMIT = 6;

    /** Sectors drawn on the Overview heatmap (the largest by market cap). */
    public const HEATMAP_SECTORS = 12;

    /** Change % at which a heatmap tile reaches its strongest colour. */
    public const FULL_COLOUR_AT = 3.0;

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
     * The largest sectors with their market cap weighted change, for the compact heatmap.
     *
     * @return list<array{sector: string|null, market_cap: float, change: float|null, style: string}>
     */
    protected function heatmap(MarketOverviewService $markets): array
    {
        return collect($markets->heatmap())
            ->filter(fn (array $sector): bool => $sector['market_cap'] > 0)
            ->take(self::HEATMAP_SECTORS)
            ->map(function (array $sector): array {
                $weighted = collect($sector['stocks'])->filter(fn (array $stock): bool => ($stock['market_cap'] ?? 0) > 0 && $stock['change_percent'] !== null);
                $weight = (float) $weighted->sum('market_cap');
                $change = $weight > 0 ? $weighted->sum(fn (array $stock): float => $stock['market_cap'] * $stock['change_percent']) / $weight : null;

                return [
                    'sector' => $sector['sector'],
                    'market_cap' => $sector['market_cap'],
                    'change' => $change,
                    'style' => $this->tileStyle($change),
                ];
            })->values()->all();
    }

    /**
     * Tile colour from the change: positive or negative token mixed into the card surface, stronger for bigger moves.
     */
    protected function tileStyle(?float $change): string
    {
        if ($change === null || round($change, 2) == 0.0) {
            return 'background-color: var(--color-navy-600)';
        }

        $strength = (int) round(25 + min(abs($change) / self::FULL_COLOUR_AT, 1) * 60);
        $token = $change > 0 ? 'positive' : 'negative';

        return "background-color: color-mix(in oklab, var(--color-{$token}) {$strength}%, var(--color-navy-900))";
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
