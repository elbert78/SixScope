<?php

namespace App\Livewire;

use App\Enums\TransactionType;
use App\Livewire\Concerns\PicksStock;
use App\Models\Portfolio as PortfolioModel;
use App\Models\PortfolioDividend;
use App\Models\Stock;
use App\Models\Transaction;
use App\Models\User;
use App\Services\MarketData\TradingCalendar;
use App\Services\Portfolio\ExpectedDividendService;
use App\Services\Portfolio\PortfolioCalculator;
use App\Services\Portfolio\PortfolioService;
use App\Services\Portfolio\SellExceedsHoldingException;
use App\Support\ChartPalette;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The Portfolio page (PF-1..6): portfolios, transactions, holdings, expected dividends and the value chart.
 * Every query goes through the signed-in user's own portfolios, so another user's rows are never reachable.
 */
class Portfolio extends Component
{
    use PicksStock, WithPagination;

    public const CHART_RANGES = ['1M' => 30, '3M' => 91, '6M' => 182, '1Y' => 365, 'ALL' => null];

    public const PER_PAGE = 15;

    #[Url(as: 'p')]
    public ?int $portfolioId = null;

    #[Locked]
    public string $chartRange = '6M';

    /** @var 'create'|'edit'|null */
    public ?string $portfolioForm = null;

    /** @var array{name: string, buy_fee_pct: string, sell_fee_pct: string, dividend_tax_pct: string} */
    public array $portfolio = ['name' => '', 'buy_fee_pct' => '', 'sell_fee_pct' => '', 'dividend_tax_pct' => ''];

    public bool $transactionFormOpen = false;

    public ?int $editingTransactionId = null;

    /** @var array{type: string, traded_on: string, lots: string, price: string, fee: string, notes: string} */
    public array $transaction = ['type' => 'buy', 'traded_on' => '', 'lots' => '', 'price' => '', 'fee' => '', 'notes' => ''];

    public ?int $editingDividendId = null;

    /** @var array{shares: string, amount_per_share: string, tax: string} */
    public array $dividend = ['shares' => '', 'amount_per_share' => '', 'tax' => ''];

    public ?string $flash = null;

    /** Records the Expected Dividends of ex-dates that passed since the page was last opened. */
    public function mount(ExpectedDividendService $expected): void
    {
        $expected->syncForUser($this->user());
    }

    private function user(): User
    {
        return Auth::user();
    }

    #[Computed]
    public function portfolios(): Collection
    {
        return $this->user()->portfolios()->orderBy('name')->orderBy('id')->get();
    }

    /** The selected portfolio: the requested one if it is the user's, otherwise their first. */
    #[Computed]
    public function selected(): ?PortfolioModel
    {
        return $this->portfolios->firstWhere('id', $this->portfolioId) ?? $this->portfolios->first();
    }

    public function selectPortfolio(int $id): void
    {
        $this->portfolioId = $this->user()->portfolios()->findOrFail($id)->id;
        $this->resetForms();
        $this->resetPage();
        $this->dispatchChart();
    }

    public function startCreatePortfolio(): void
    {
        $this->resetForms();
        $this->portfolioForm = 'create';
        $this->portfolio = [
            'name' => '',
            'buy_fee_pct' => PortfolioModel::DEFAULT_BUY_FEE_PCT,
            'sell_fee_pct' => PortfolioModel::DEFAULT_SELL_FEE_PCT,
            'dividend_tax_pct' => PortfolioModel::DEFAULT_DIVIDEND_TAX_PCT,
        ];
    }

    public function startEditPortfolio(): void
    {
        $selected = $this->selected;
        abort_if($selected === null, 404);

        $this->resetForms();
        $this->portfolioForm = 'edit';
        $this->portfolio = [
            'name' => $selected->name,
            'buy_fee_pct' => $this->plain($selected->buy_fee_pct),
            'sell_fee_pct' => $this->plain($selected->sell_fee_pct),
            'dividend_tax_pct' => $this->plain($selected->dividend_tax_pct),
        ];
    }

    public function savePortfolio(PortfolioService $service): void
    {
        $data = array_map(fn (string $value): ?string => trim($value) === '' ? null : trim($value), $this->portfolio);

        try {
            if ($this->portfolioForm === 'create') {
                $created = $service->create($this->user(), $data);
                $this->portfolioId = $created->id;
                $this->flash = __('portfolio.created');
            } elseif ($this->portfolioForm === 'edit') {
                abort_if($this->selected === null, 404);
                $service->update($this->selected, $data);
                $this->flash = __('portfolio.updated');
            } else {
                return;
            }
        } catch (ValidationException $exception) {
            $this->showServiceErrors($exception, 'portfolio');

            return;
        }

        $this->resetForms();
        unset($this->portfolios, $this->selected);
        $this->dispatchChart();
    }

    public function startTransaction(): void
    {
        $this->resetForms();
        $this->transactionFormOpen = true;
        $this->transaction['traded_on'] = app(TradingCalendar::class)->today()->toDateString();
    }

    public function editTransaction(int $id): void
    {
        $existing = $this->ownTransactions()->with('stock')->findOrFail($id);

        $this->resetForms();
        $this->transactionFormOpen = true;
        $this->editingTransactionId = $existing->id;
        $this->stockId = $existing->stock_id;
        $this->stockQuery = $existing->stock->ticker;
        $this->transaction = [
            'type' => $existing->type->value,
            'traded_on' => $existing->traded_on->toDateString(),
            'lots' => (string) $existing->lots,
            'price' => $this->plain($existing->price),
            'fee' => $existing->fee === null ? '' : $this->plain($existing->fee),
            'notes' => (string) $existing->notes,
        ];
    }

    public function saveTransaction(PortfolioService $service): void
    {
        $selected = $this->selected;
        abort_if($selected === null, 404);

        $data = [
            'stock_id' => $this->stockId,
            'type' => $this->transaction['type'],
            'traded_on' => $this->transaction['traded_on'],
            'lots' => $this->transaction['lots'] === '' ? null : $this->transaction['lots'],
            'price' => $this->transaction['price'] === '' ? null : $this->transaction['price'],
            'fee' => trim($this->transaction['fee']) === '' ? null : trim($this->transaction['fee']),
            'notes' => trim($this->transaction['notes']) === '' ? null : trim($this->transaction['notes']),
        ];

        try {
            if ($this->editingTransactionId !== null) {
                $service->updateTransaction($this->ownTransactions()->findOrFail($this->editingTransactionId), $data);
            } else {
                $service->recordTransaction($selected, $data);
            }
        } catch (SellExceedsHoldingException $exception) {
            $this->resetErrorBag();
            $this->addError('transaction.lots', __('portfolio.errors.sell_exceeds', [
                'ticker' => Stock::query()->whereKey($exception->stockId)->value('ticker') ?? '',
                'date' => Format::date($exception->date),
                'requested' => Format::number((float) $exception->requested),
                'available' => Format::number((float) $exception->available),
            ]));

            return;
        } catch (ValidationException $exception) {
            $this->showServiceErrors($exception, 'transaction');

            return;
        }

        $this->flash = __($this->editingTransactionId !== null ? 'portfolio.transaction_updated' : 'portfolio.transaction_recorded');
        $this->resetForms();
        $this->dispatchChart();
    }

    public function deleteTransaction(int $id, PortfolioService $service): void
    {
        $existing = $this->ownTransactions()->findOrFail($id);

        try {
            $service->deleteTransaction($existing);
        } catch (SellExceedsHoldingException $exception) {
            $this->flash = null;
            $this->addError('transactionDelete', __('portfolio.errors.delete_blocked', [
                'ticker' => $existing->stock->ticker,
                'date' => Format::date($exception->date),
            ]));

            return;
        }

        $this->flash = __('portfolio.transaction_deleted');
        $this->resetErrorBag();
        $this->dispatchChart();
    }

    public function editDividend(int $id): void
    {
        $existing = $this->ownDividends()->findOrFail($id);

        $this->resetForms();
        $this->editingDividendId = $existing->id;
        $this->dividend = [
            'shares' => (string) $existing->shares,
            'amount_per_share' => $this->plain($existing->amount_per_share),
            'tax' => '',
        ];
    }

    public function saveDividend(PortfolioService $service): void
    {
        $existing = $this->ownDividends()->findOrFail($this->editingDividendId);
        $data = array_filter($this->dividend, fn (string $value): bool => trim($value) !== '');

        try {
            $service->updateDividend($existing, $data);
        } catch (ValidationException $exception) {
            $this->showServiceErrors($exception, 'dividend');

            return;
        }

        $this->flash = __('portfolio.dividend_updated');
        $this->resetForms();
    }

    public function deleteDividend(int $id, PortfolioService $service): void
    {
        $service->deleteDividend($this->ownDividends()->findOrFail($id));
        $this->flash = __('portfolio.dividend_deleted');
    }

    public function cancel(): void
    {
        $this->resetForms();
    }

    public function setChartRange(string $range): void
    {
        if (array_key_exists($range, self::CHART_RANGES)) {
            $this->chartRange = $range;
            $this->dispatchChart();
        }
    }

    /**
     * @return Builder<Transaction>
     */
    private function ownTransactions(): Builder
    {
        abort_if($this->selected === null, 404);

        return $this->selected->transactions()->getQuery();
    }

    /**
     * @return Builder<PortfolioDividend>
     */
    private function ownDividends(): Builder
    {
        abort_if($this->selected === null, 404);

        return $this->selected->dividends()->getQuery();
    }

    private function resetForms(): void
    {
        $this->resetErrorBag();
        $this->portfolioForm = null;
        $this->transactionFormOpen = false;
        $this->editingTransactionId = null;
        $this->editingDividendId = null;
        $this->clearStock();
        $this->transaction = ['type' => TransactionType::Buy->value, 'traded_on' => '', 'lots' => '', 'price' => '', 'fee' => '', 'notes' => ''];
        $this->dividend = ['shares' => '', 'amount_per_share' => '', 'tax' => ''];
    }

    /** A form field value for a decimal column, without trailing zeros. */
    private function plain(mixed $value): string
    {
        $text = (string) $value;

        return str_contains($text, '.') ? rtrim(rtrim($text, '0'), '.') : $text;
    }

    /**
     * Series for the value chart, in the payload shape of the shared `priceChart` Alpine component.
     *
     * @return array{mode: string, granularity: string, range: string, labels: list<string>, datasets: list<array{label: string, color: string, data: list<float>}>}
     */
    private function chartPayload(PortfolioCalculator $calculator, TradingCalendar $calendar): array
    {
        $today = $calendar->today();
        $days = self::CHART_RANGES[$this->chartRange];
        $series = $this->selected === null
            ? []
            : $calculator->valueSeries($this->selected, $days === null ? $today->subYears(30) : $today->subDays($days), $today);

        return [
            'mode' => 'price',
            'granularity' => 'daily',
            // The payload contract uses null for "all data" (the ALL button).
            'range' => self::CHART_RANGES[$this->chartRange] === null ? null : $this->chartRange,
            'labels' => array_column($series, 'date'),
            'datasets' => [['label' => __('portfolio.chart_series'), 'color' => ChartPalette::SERIES[0], 'data' => array_column($series, 'value')]],
        ];
    }

    private function dispatchChart(): void
    {
        $this->dispatch('chart-data', chart: $this->chartPayload(app(PortfolioCalculator::class), app(TradingCalendar::class)), id: $this->getId());
    }

    public function render(PortfolioCalculator $calculator, TradingCalendar $calendar)
    {
        $selected = $this->selected;

        return view('livewire.portfolio', [
            'selected' => $selected,
            'holdings' => $selected ? $calculator->holdings($selected) : collect(),
            'totals' => $selected ? $calculator->totals($selected) : null,
            'transactions' => $selected
                ? $selected->transactions()->with('stock')->orderByDesc('traded_on')->orderByDesc('id')->paginate(self::PER_PAGE)
                : null,
            'dividends' => $selected ? $selected->dividends()->with('stock')->orderByDesc('ex_date')->get() : collect(),
            'calculator' => $calculator,
            'chart' => $this->chartPayload($calculator, $calendar),
            'ranges' => array_keys(self::CHART_RANGES),
            'stockResults' => $this->stockResults,
        ])->layout('components.layouts.app', [
            'title' => __('nav.items.portfolio'),
            'breadcrumbs' => [__('nav.groups.mine'), __('nav.items.portfolio')],
        ]);
    }
}
