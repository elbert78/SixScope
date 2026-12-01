<?php

namespace App\Listeners;

use App\Models\Stock;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Registered;

/**
 * Adds the stock a guest tried to watch (remembered in the session) once they log in or register.
 */
class AddPendingWatchlistStock
{
    public const SESSION_KEY = 'watchlist.pending';

    public function handle(Login|Registered $event): void
    {
        $user = $event->user;

        if (! $user instanceof User || ! session()->has(self::SESSION_KEY)) {
            return;
        }

        $ticker = session()->pull(self::SESSION_KEY);
        $stock = Stock::where('ticker', $ticker)->first();

        if (! $stock) {
            return;
        }

        $user->watchlistStocks()->syncWithoutDetaching([$stock->getKey()]);

        session()->flash('status', __('watchlist.added_after_login', ['ticker' => $stock->ticker]));
    }
}
