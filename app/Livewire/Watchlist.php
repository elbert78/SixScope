<?php

namespace App\Livewire;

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

    public function render()
    {
        return view('livewire.watchlist', [
            'stocks' => Auth::user()->watchlistStocks()->orderBy('ticker')->get(),
        ])->layout('components.layouts.app', [
            'title' => __('nav.items.watchlist'),
            'breadcrumbs' => [__('nav.groups.mine'), __('nav.items.watchlist')],
        ]);
    }
}
