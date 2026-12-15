<?php

namespace App\Livewire;

use App\Models\MarketIndex;
use App\Models\Stock;
use App\Support\StockScreen;
use Illuminate\Support\Carbon;
use Livewire\Component;

class Home extends Component
{
    public function render()
    {
        $indices = MarketIndex::query()
            ->whereNotNull('value')
            ->orderByRaw("CASE symbol WHEN '^JKSE' THEN 0 ELSE 1 END")
            ->orderBy('symbol')
            ->get();

        $withChange = fn () => Stock::query()
            ->whereNotNull('price')
            ->whereNotNull('previous_close')
            ->where('previous_close', '!=', 0);

        $gainers = StockScreen::applySort($withChange()->whereColumn('price', '>', 'previous_close'), 'price_change_percent', 'desc')
            ->limit(5)->get();
        $losers = StockScreen::applySort($withChange()->whereColumn('price', '<', 'previous_close'), 'price_change_percent', 'asc')
            ->limit(5)->get();

        $featured = StockScreen::applySort(Stock::query(), 'market_cap', 'desc')->limit(6)->get();

        $dataDate = collect([
            Stock::max('data_date'),
            $indices->max('data_date'),
        ])->filter()->map(fn ($d) => Carbon::parse($d))->max();

        return view('livewire.home', [
            'indices' => $indices,
            'gainers' => $gainers,
            'losers' => $losers,
            'featured' => $featured,
            'dataDate' => $dataDate,
            'hasData' => $featured->isNotEmpty() || $indices->isNotEmpty(),
        ])->layout('components.layouts.app', [
            'title' => __('nav.items.overview'),
            'breadcrumbs' => [__('nav.groups.main'), __('nav.items.overview')],
        ]);
    }
}
