<?php

namespace App\Livewire\Admin;

use App\Models\Stock;
use App\Services\MarketData\MarketSnapshotService;
use App\Services\StockData\StockDataUnavailableException;
use App\Services\StockData\UnknownTickerException;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Admin Universe page (ADM-2): add a ticker TradingView knows (DATA-3) and see Admin-added and Inactive stocks.
 */
class Universe extends Component
{
    use WithPagination;

    public const PER_PAGE = 25;

    public string $ticker = '';

    public ?string $message = null;

    public ?string $error = null;

    public function add(MarketSnapshotService $universe): void
    {
        $this->message = null;
        $this->error = null;

        $validated = $this->validate(['ticker' => ['required', 'string', 'max:20']]);

        try {
            $stock = $universe->addTicker($validated['ticker'], Auth::user());
        } catch (UnknownTickerException) {
            $this->addError('ticker', __('admin.universe_unknown_ticker', ['ticker' => strtoupper(trim($validated['ticker']))]));

            return;
        } catch (StockDataUnavailableException) {
            $this->error = __('admin.universe_provider_unavailable');

            return;
        }

        $this->reset('ticker');
        $this->resetPage('addedPage');
        $this->message = __('admin.universe_added', ['ticker' => $stock->ticker]);
    }

    public function render()
    {
        return view('livewire.admin.universe', [
            'added' => Stock::query()->whereNotNull('added_by')->with('addedBy')->orderBy('ticker')->paginate(self::PER_PAGE, pageName: 'addedPage'),
            'inactive' => Stock::query()->where('is_active', false)->orderBy('ticker')->paginate(self::PER_PAGE, pageName: 'inactivePage'),
        ])->layout('components.layouts.app', [
            'title' => __('admin.universe_title'),
            'breadcrumbs' => [__('nav.items.admin'), __('admin.universe_title')],
        ]);
    }
}
