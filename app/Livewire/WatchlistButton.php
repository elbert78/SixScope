<?php

namespace App\Livewire;

use App\Listeners\AddPendingWatchlistStock;
use App\Models\Stock;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

class WatchlistButton extends Component
{
    #[Locked]
    public Stock $stock;

    public bool $compact = false;

    public bool $watching = false;

    public ?string $message = null;

    public bool $failed = false;

    public function mount(Stock $stock, bool $compact = false): void
    {
        $this->stock = $stock;
        $this->compact = $compact;
        $this->refreshState();
    }

    public function toggle()
    {
        $user = Auth::user();

        if (! $user) {
            session()->put(AddPendingWatchlistStock::SESSION_KEY, $this->stock->ticker);
            session()->put('url.intended', route('stocks.show', $this->stock));

            return $this->redirectRoute('login');
        }

        $this->message = null;
        $this->failed = false;

        try {
            if ($user->watchlistStocks()->whereKey($this->stock->getKey())->exists()) {
                $user->watchlistStocks()->detach($this->stock->getKey());
                $this->message = __('watchlist.removed', ['ticker' => $this->stock->ticker]);
            } else {
                $user->watchlistStocks()->syncWithoutDetaching([$this->stock->getKey()]);
                $this->message = __('watchlist.added', ['ticker' => $this->stock->ticker]);
            }
        } catch (Throwable $e) {
            report($e);
            $this->failed = true;
            $this->message = __('watchlist.failed');
        }

        $this->refreshState();
    }

    private function refreshState(): void
    {
        $this->watching = Auth::check()
            && Auth::user()->watchlistStocks()->whereKey($this->stock->getKey())->exists();
    }

    public function render()
    {
        return view('livewire.watchlist-button');
    }
}
