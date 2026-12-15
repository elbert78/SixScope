<?php

namespace App\Livewire;

use App\Models\MarketIndex;
use App\Models\Stock;
use App\Support\StockScreen;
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

    public function render()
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
            'stocksAsOf' => Stock::query()->active()->max('as_of'),
            'hasData' => $breadth['total'] > 0 || $indices->isNotEmpty(),
        ])->layout('components.layouts.app', [
            'title' => __('nav.items.overview'),
            'breadcrumbs' => [__('nav.groups.main'), __('nav.items.overview')],
        ]);
    }
}
