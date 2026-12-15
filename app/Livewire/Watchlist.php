<?php

namespace App\Livewire;

use App\Models\CorporateEvent;
use App\Services\MarketData\TradingCalendar;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Watchlist extends Component
{
    public ?string $message = null;

    public function remove(string $ticker): void
    {
        $user = Auth::user();
        $stock = $user->watchlistStocks()->where('ticker', $ticker)->first();

        if ($stock) {
            $user->watchlistStocks()->detach($stock->getKey());
            $this->message = __('watchlist.removed', ['ticker' => $stock->ticker]);
        }
    }

    public function render(TradingCalendar $calendar)
    {
        $stocks = Auth::user()->watchlistStocks()->with('ratios')->orderBy('ticker')->get();

        // The next corporate event on or after today (Jakarta date) per stock.
        $nextEvents = CorporateEvent::query()
            ->whereIn('stock_id', $stocks->modelKeys())
            ->whereDate('date', '>=', $calendar->today()->toDateString())
            ->orderBy('date')
            ->get()
            ->unique('stock_id')
            ->keyBy('stock_id');

        return view('livewire.watchlist', [
            'stocks' => $stocks,
            'nextEvents' => $nextEvents,
        ])->layout('components.layouts.app', [
            'title' => __('nav.items.watchlist'),
            'breadcrumbs' => [__('nav.groups.mine'), __('nav.items.watchlist')],
        ]);
    }
}
