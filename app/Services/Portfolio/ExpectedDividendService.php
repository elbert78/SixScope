<?php

namespace App\Services\Portfolio;

use App\Enums\CorporateEventType;
use App\Enums\DividendStatus;
use App\Models\CorporateEvent;
use App\Models\Portfolio;
use App\Models\PortfolioDividend;
use App\Models\Transaction;
use App\Models\User;
use App\Services\MarketData\TradingCalendar;
use App\Support\Decimal;
use Illuminate\Support\Collection;

/**
 * Records Expected Dividends (PF-5): for each dividend Corporate Event with an amount and an ex-date up to today,
 * every Portfolio that held the stock at the close of the Trading Day before the ex-date gets one row
 * (shares x amount, tax at the Portfolio's rate). Rows the user edited or deleted are never touched.
 */
class ExpectedDividendService
{
    public function __construct(
        private readonly PortfolioCalculator $calculator,
        private readonly TradingCalendar $calendar,
    ) {}

    /**
     * Creates the missing rows for every Portfolio and stock with Transactions. Existing rows (Expected, Edited or deleted) are left alone.
     *
     * @return int rows created
     */
    public function syncAll(): int
    {
        $created = 0;

        Transaction::query()->select('portfolio_id', 'stock_id')->distinct()->get()
            ->groupBy('portfolio_id')
            ->each(function (Collection $pairs, int $portfolioId) use (&$created): void {
                $portfolio = Portfolio::find($portfolioId);

                foreach ($pairs as $pair) {
                    $created += $this->reconcile($portfolio, $pair->stock_id, refreshExpected: false);
                }
            });

        return $created;
    }

    /**
     * syncAll() for one user's Portfolios: a dividend whose ex-date has passed since the page was last opened gets its rows.
     *
     * @return int rows created
     */
    public function syncForUser(User $user): int
    {
        $created = 0;

        foreach ($user->portfolios()->get() as $portfolio) {
            foreach ($portfolio->transactions()->distinct()->pluck('stock_id') as $stockId) {
                $created += $this->reconcile($portfolio, $stockId, refreshExpected: false);
            }
        }

        return $created;
    }

    /**
     * syncAll() for the Portfolios that hold one stock: called after new dividend events were stored for it.
     *
     * @return int rows created
     */
    public function syncStock(int $stockId): int
    {
        $created = 0;

        Portfolio::query()->whereHas('transactions', fn ($query) => $query->where('stock_id', $stockId))->get()
            ->each(function (Portfolio $portfolio) use ($stockId, &$created): void {
                $created += $this->reconcile($portfolio, $stockId, refreshExpected: false);
            });

        return $created;
    }

    /**
     * Brings one Portfolio's rows for one stock in line with its Transactions: creates missing rows and, when
     * $refreshExpected (after a Transaction changed), re-computes Expected rows whose shares changed or removes them
     * when no shares were held. Edited and soft-deleted rows are never changed.
     *
     * @return int rows created
     */
    public function reconcile(Portfolio $portfolio, int $stockId, bool $refreshExpected = true): int
    {
        $transactions = $portfolio->transactions()->where('stock_id', $stockId)->get();
        $today = $this->calendar->today()->toDateString();
        $created = 0;

        $events = CorporateEvent::query()
            ->where('stock_id', $stockId)
            ->where('type', CorporateEventType::Dividend->value)
            ->whereNotNull('amount')->where('amount', '>', 0)
            ->whereDate('date', '<=', $today)
            ->get();

        $existing = PortfolioDividend::withTrashed()->where('portfolio_id', $portfolio->id)->where('stock_id', $stockId)->get()
            ->keyBy(fn (PortfolioDividend $row): string => $row->ex_date->toDateString());

        foreach ($events as $event) {
            $exDate = $event->date->toDateString();
            $held = $this->calculator->sharesHeldAt($transactions, $stockId, $this->calendar->previousTradingDay($event->date));
            $row = $existing->get($exDate);

            if ($row === null) {
                if ($held > 0) {
                    $this->store($portfolio, $stockId, $exDate, $held, (string) $event->amount);
                    $created++;
                }

                continue;
            }

            if (! $refreshExpected || $row->trashed() || $row->status !== DividendStatus::Expected) {
                continue;
            }

            if ($held === 0) {
                $row->forceDelete();
            } elseif ($held !== $row->shares) {
                $this->fill($row, $portfolio, $held, (string) $event->amount)->save();
            }
        }

        return $created;
    }

    private function store(Portfolio $portfolio, int $stockId, string $exDate, int $shares, string $amount): void
    {
        $row = new PortfolioDividend([
            'portfolio_id' => $portfolio->id,
            'stock_id' => $stockId,
            'ex_date' => $exDate,
            'status' => DividendStatus::Expected,
        ]);

        $this->fill($row, $portfolio, $shares, $amount)->save();
    }

    private function fill(PortfolioDividend $row, Portfolio $portfolio, int $shares, string $amount): PortfolioDividend
    {
        $gross = Decimal::round(Decimal::mul($shares, $amount), 2);
        $tax = Decimal::round(Decimal::div(Decimal::mul($gross, $portfolio->dividend_tax_pct), 100), 2);

        return $row->fill([
            'shares' => $shares,
            'amount_per_share' => $amount,
            'gross' => $gross,
            'tax' => $tax,
            'net' => Decimal::sub($gross, $tax),
        ]);
    }
}
