<?php

namespace App\Livewire;

use App\Enums\CorporateEventType;
use App\Models\CorporateEvent;
use App\Models\Stock;
use App\Services\MarketData\PriceHistoryService;
use App\Services\MarketData\StockFundamentalsService;
use App\Services\MarketData\TradingCalendar;
use App\Services\News\NewsQuery;
use App\Services\Valuation\ValuationService;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The Stock page (STK-1..9): a header and tabs. Only the active tab loads its data.
 */
class StockShow extends Component
{
    use WithPagination;

    /** Tab keys, in display order. */
    public const TABS = ['overview', 'valuation', 'financials', 'ownership', 'dividends', 'technical', 'news'];

    /** News items per page on the News tab (STK-10). */
    public const NEWS_PER_PAGE = 20;

    /** Years of dividend history shown (STK-9). */
    public const DIVIDEND_YEARS = 5;

    /** Quarters and years of financial statements shown (STK-7). */
    public const QUARTERS = 4;

    public const ANNUAL_YEARS = 4;

    /** Observations a valuation history needs before its min-median-max band is drawn (STK-6); fewer show "Building history". */
    public const MIN_BAND_OBSERVATIONS = 20;

    /** Annual rows shown on the Financials tab: statement and line item. */
    public const ANNUAL_ITEMS = [['income', 'net_income'], ['balance', 'total_assets'], ['balance', 'total_equity']];

    public const STATEMENTS = ['income', 'balance', 'cashflow'];

    /** Widget script of the TradingView Advanced Chart (STK-2a). */
    public const TRADINGVIEW_SCRIPT = 'https://s3.tradingview.com/external-embedding/embed-widget-advanced-chart.js';

    public Stock $stock;

    #[Url(as: 'tab', except: 'overview')]
    public string $tab = 'overview';

    /**
     * Tops up the stock's Yahoo data when the page opens: daily bars missing since the last Trading Day and fundamentals
     * older than 24 hours. A Yahoo failure keeps what is stored.
     */
    public function mount(Stock $stock, StockFundamentalsService $fundamentals, PriceHistoryService $history): void
    {
        $this->stock = $stock;

        $history->ensureDaily($stock);
        $fundamentals->ensureFresh($stock);
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, self::TABS, true)) {
            $this->tab = $tab;
        }
    }

    /**
     * The TradingView Advanced Chart config for the stock (STK-2a).
     *
     * @return array<string, mixed>
     */
    protected function tradingViewConfig(): array
    {
        return [
            'src' => self::TRADINGVIEW_SCRIPT,
            'symbol' => 'IDX:'.$this->stock->ticker,
            'interval' => 'D',
            'theme' => 'dark',
            'timezone' => 'Asia/Jakarta',
            'locale' => app()->getLocale() === 'id' ? 'id_ID' : 'en',
        ];
    }

    /**
     * Quarterly (latest 4) and annual (4 years) statements as period columns and line-item rows (STK-7).
     *
     * @return array{
     *     quarterly: array<string, array{periods: list<string>, rows: list<array{item: string, label: string, values: array<string, float>}>}>,
     *     annual: array{periods: list<string>, rows: list<array{statement: string, item: string, label: string, values: array<string, float>}>},
     *     hasData: bool
     * }
     */
    protected function financials(): array
    {
        $rows = $this->stock->financialStatements()->get(['statement', 'period', 'period_end', 'line_item', 'value']);
        $dated = fn (Collection $group): Collection => $group->mapWithKeys(fn ($row) => [$row->period_end->toDateString() => $row->value]);

        $quarterRows = $rows->where('period', 'quarterly');
        $quarterPeriods = $quarterRows->map(fn ($row) => $row->period_end->toDateString())->unique()->sortDesc()->take(self::QUARTERS)->values();

        $quarterly = [];
        foreach (self::STATEMENTS as $statement) {
            $items = $quarterRows->where('statement', $statement)->filter(fn ($row) => $quarterPeriods->contains($row->period_end->toDateString()));
            $quarterly[$statement] = [
                'periods' => $quarterPeriods->all(),
                'rows' => $this->orderedItems($statement, $items->pluck('line_item')->unique()->all())
                    ->map(fn (string $item): array => [
                        'item' => $item,
                        'label' => $this->lineItemLabel($item),
                        'values' => $dated($items->where('line_item', $item))->all(),
                    ])->all(),
            ];
        }

        $annualRows = $rows->where('period', 'annual');
        $annualPeriods = $annualRows
            ->filter(fn ($row) => collect(self::ANNUAL_ITEMS)->contains(fn (array $pair) => $pair === [$row->statement, $row->line_item]))
            ->map(fn ($row) => $row->period_end->toDateString())->unique()->sortDesc()->take(self::ANNUAL_YEARS)->values();

        $annual = [
            'periods' => $annualPeriods->all(),
            'rows' => array_map(fn (array $pair): array => [
                'statement' => $pair[0],
                'item' => $pair[1],
                'label' => $this->lineItemLabel($pair[1]),
                'values' => $dated($annualRows->where('statement', $pair[0])->where('line_item', $pair[1]))->all(),
            ], self::ANNUAL_ITEMS),
        ];

        return ['quarterly' => $quarterly, 'annual' => $annual, 'hasData' => $rows->isNotEmpty()];
    }

    /**
     * Dividend history (ex-date and amount, last 5 years), the amounts per year, and the next ex-dividend date (STK-9).
     *
     * @return array{history: Collection<int, CorporateEvent>, byYear: array<int, float>, next: ?CarbonInterface}
     */
    protected function dividends(TradingCalendar $calendar): array
    {
        $today = $calendar->today();

        $history = $this->stock->corporateEvents()
            ->where('type', CorporateEventType::Dividend->value)
            ->whereNotNull('amount')
            ->whereDate('date', '<=', $today->toDateString())
            ->whereDate('date', '>', $today->subYears(self::DIVIDEND_YEARS)->toDateString())
            ->orderByDesc('date')
            ->get();

        $byYear = $history->groupBy(fn ($event) => (int) $event->date->format('Y'))
            ->map(fn (Collection $events) => (float) $events->sum('amount'))
            ->sortKeys()
            ->all();

        $next = $this->stock->corporateEvents()
            ->where('type', CorporateEventType::Dividend->value)
            ->whereDate('date', '>=', $today->toDateString())
            ->orderBy('date')
            ->first()?->date
            ?? ($this->stock->ratios?->last_ex_dividend_date?->gte($today->startOfDay()) ? $this->stock->ratios->last_ex_dividend_date : null);

        return ['history' => $history, 'byYear' => $byYear, 'next' => $next];
    }

    /**
     * Known line items first, in lang order, then unknown ones alphabetically.
     *
     * @param  list<string>  $present
     * @return Collection<int, string>
     */
    private function orderedItems(string $statement, array $present): Collection
    {
        $labels = __("stock.line_items.{$statement}");
        $known = is_array($labels) ? array_keys($labels) : [];

        return collect($known)->filter(fn (string $item) => in_array($item, $present, true))
            ->merge(collect($present)->diff($known)->sort())
            ->values();
    }

    private function lineItemLabel(string $item): string
    {
        foreach (self::STATEMENTS as $statement) {
            $key = "stock.line_items.{$statement}.{$item}";

            if (__($key) !== $key) {
                return __($key);
            }
        }

        return Str::headline($item);
    }

    public function render(ValuationService $valuation, TradingCalendar $calendar, NewsQuery $newsQuery)
    {
        $tab = in_array($this->tab, self::TABS, true) ? $this->tab : 'overview';

        $this->stock->loadMissing(['ratios', 'quote']);

        $data = match ($tab) {
            'valuation' => ['valuation' => $valuation->forStock($this->stock)],
            'financials' => ['financials' => $this->financials()],
            'ownership' => ['ownership' => $this->stock->ownership],
            'dividends' => ['dividends' => $this->dividends($calendar)],
            'technical' => ['tradingView' => $this->tradingViewConfig()],
            'news' => ['news' => $newsQuery->forStock($this->stock, self::NEWS_PER_PAGE)],
            default => [],
        };

        return view('livewire.stock-show', ['activeTab' => $tab] + $data)
            ->layout('components.layouts.app', [
                'title' => $this->stock->ticker.' - '.$this->stock->name,
                'initials' => Str::substr($this->stock->ticker, 0, 2),
                'breadcrumbs' => [
                    __('nav.groups.main'),
                    [__('nav.items.screener'), route('screener')],
                    $this->stock->ticker,
                ],
            ]);
    }
}
