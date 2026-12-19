<?php

namespace App\Services\Portfolio;

use App\Enums\TransactionType;
use App\Models\Portfolio;
use App\Models\Stock;
use App\Models\StockPrice;
use App\Models\Transaction;
use App\Models\User;
use App\Services\MarketData\PriceHistoryService;
use App\Support\Decimal;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Read side of Portfolios (PF-4, PF-6): holdings, totals and the value series.
 *
 * Method: the average-cost method. A buy sets Average Cost = (old shares x old Average Cost + gross + buy fee) / new shares,
 * so buy fees are part of the cost. A sell leaves Average Cost untouched and realises
 * (gross - sell fee) - Average Cost x shares sold.
 *
 * Rounding: every calculation keeps 8 decimals (see Decimal). Fees, proceeds and every money figure returned are rounded
 * half away from zero to 2 decimals once, at the end (fees at the moment they are computed). Average Cost is returned with 4 decimals.
 * Unrealized P/L is market value minus cost basis (shares x Average Cost); the sell fee that selling today would cost is not deducted.
 * Today's change is shares x (price - previous close) for the shares held now; shares bought today are valued against yesterday's close too.
 */
class PortfolioCalculator
{
    public function __construct(private readonly PriceHistoryService $history) {}

    /**
     * The fee of one Transaction: the user's override, else shares x price x the Portfolio's buy or sell rate, rounded to 2 decimals.
     */
    public function fee(Portfolio $portfolio, Transaction $transaction): string
    {
        if ($transaction->fee !== null) {
            return Decimal::round($transaction->fee, 2);
        }

        $rate = $transaction->type === TransactionType::Buy ? $portfolio->buy_fee_pct : $portfolio->sell_fee_pct;

        return Decimal::round(Decimal::div(Decimal::mul($this->gross($transaction), $rate), 100), 2);
    }

    /**
     * Shares x price, before fees.
     */
    public function gross(Transaction $transaction): string
    {
        return Decimal::mul($transaction->shares(), $transaction->price);
    }

    /**
     * Per stock id: the state after replaying the Transactions (all of them, or those traded up to and including $upTo).
     * Closed positions stay in the result with 0 shares so their realized P/L is kept.
     *
     * @return array<int, array{shares: int, average_cost: string, realized: string}>
     */
    public function positions(Portfolio $portfolio, ?CarbonInterface $upTo = null): array
    {
        $transactions = $portfolio->transactions()
            ->when($upTo !== null, fn ($query) => $query->whereDate('traded_on', '<=', $upTo->toDateString()))
            ->get();

        return $this->replay($portfolio, $transactions);
    }

    /**
     * @param  iterable<Transaction>  $transactions
     * @return array<int, array{shares: int, average_cost: string, realized: string}>
     */
    public function replay(Portfolio $portfolio, iterable $transactions): array
    {
        $positions = [];

        foreach (self::ordered($transactions) as $transaction) {
            $position = $positions[$transaction->stock_id] ?? ['shares' => 0, 'average_cost' => '0', 'realized' => '0'];
            $shares = $transaction->shares();
            $gross = $this->gross($transaction);
            $fee = $this->fee($portfolio, $transaction);

            if ($transaction->type === TransactionType::Buy) {
                $cost = Decimal::add(Decimal::mul($position['shares'], $position['average_cost']), Decimal::add($gross, $fee));
                $position['shares'] += $shares;
                $position['average_cost'] = Decimal::div($cost, $position['shares']);
            } else {
                $proceeds = Decimal::sub($gross, $fee);
                $position['realized'] = Decimal::add($position['realized'], Decimal::sub($proceeds, Decimal::mul($position['average_cost'], $shares)));
                $position['shares'] -= $shares;
            }

            $positions[$transaction->stock_id] = $position;
        }

        return $positions;
    }

    /**
     * Transactions in replay order: by date, buys before sells on the same day, then by id (unsaved ones last).
     *
     * @param  iterable<Transaction>  $transactions
     * @return list<Transaction>
     */
    public static function ordered(iterable $transactions): array
    {
        $list = $transactions instanceof Collection ? $transactions->all() : iterator_to_array($transactions, false);

        usort($list, fn (Transaction $a, Transaction $b): int => [$a->traded_on->toDateString(), $a->type->value, $a->id ?? PHP_INT_MAX]
            <=> [$b->traded_on->toDateString(), $b->type->value, $b->id ?? PHP_INT_MAX]);

        return $list;
    }

    /**
     * Shares of one stock held at the close of $date, from the given Transactions.
     *
     * @param  iterable<Transaction>  $transactions
     */
    public function sharesHeldAt(iterable $transactions, int $stockId, CarbonInterface $date): int
    {
        $shares = 0;

        foreach ($transactions as $transaction) {
            if ($transaction->stock_id === $stockId && $transaction->traded_on->toDateString() <= $date->toDateString()) {
                $shares += $transaction->type === TransactionType::Buy ? $transaction->shares() : -$transaction->shares();
            }
        }

        return $shares;
    }

    /**
     * One row per stock that has Transactions, sorted by ticker. Closed positions (0 shares) are omitted unless $includeClosed.
     * Money is in rupiah, rounded to 2 decimals; the price fields are null when the stock has no Quote.
     *
     * @return Collection<int, array{stock: Stock, shares: int, lots: int, average_cost: float, cost_basis: float, price: float|null, previous_close: float|null, market_value: float|null, today_change: float|null, unrealized: float|null, unrealized_percent: float|null, realized: float, dividends: float}>
     */
    public function holdings(Portfolio $portfolio, bool $includeClosed = false): Collection
    {
        $positions = $this->positions($portfolio);
        $stocks = Stock::query()->with('quote')->whereIn('id', array_keys($positions))->get()->keyBy('id');
        $dividends = $portfolio->dividends()->selectRaw('stock_id, SUM(net) as total')->groupBy('stock_id')->pluck('total', 'stock_id');

        $rows = collect($positions)
            ->map(function (array $position, int $stockId) use ($stocks, $dividends): array {
                $stock = $stocks[$stockId];
                $price = $stock->quote?->price ?? $stock->price;
                $previousClose = $stock->quote?->previous_close ?? $stock->previous_close;
                $costBasis = Decimal::mul($position['shares'], $position['average_cost']);
                $open = $position['shares'] > 0;
                $marketValue = $price !== null && $open ? Decimal::mul($position['shares'], $price) : ($open ? null : '0');
                $unrealized = $marketValue === null ? null : Decimal::sub($marketValue, $costBasis);

                return [
                    'stock' => $stock,
                    'shares' => $position['shares'],
                    'lots' => intdiv($position['shares'], Transaction::SHARES_PER_LOT),
                    'average_cost' => Decimal::toFloat($position['average_cost'], 4),
                    'cost_basis' => Decimal::toFloat($costBasis),
                    'price' => $price === null ? null : (float) $price,
                    'previous_close' => $previousClose === null ? null : (float) $previousClose,
                    'market_value' => $marketValue === null ? null : Decimal::toFloat($marketValue),
                    'today_change' => $open && $price !== null && $previousClose !== null
                        ? Decimal::toFloat(Decimal::mul($position['shares'], Decimal::sub($price, $previousClose)))
                        : null,
                    'unrealized' => $unrealized === null ? null : Decimal::toFloat($unrealized),
                    'unrealized_percent' => $unrealized === null || Decimal::cmp($costBasis, 0) === 0
                        ? null
                        : Decimal::toFloat(Decimal::mul(Decimal::div($unrealized, $costBasis), 100)),
                    'realized' => Decimal::toFloat($position['realized']),
                    'dividends' => Decimal::toFloat($dividends[$stockId] ?? 0),
                ];
            })
            ->sortBy(fn (array $row): string => $row['stock']->ticker)
            ->values();

        return $includeClosed ? $rows : $rows->filter(fn (array $row): bool => $row['shares'] > 0)->values();
    }

    /**
     * Totals of one Portfolio. Realized P/L and dividends include closed positions; the rest covers open holdings.
     * A holding with no Quote counts at cost in market value and adds nothing to today's change or unrealized P/L.
     *
     * @return array{market_value: float, cost_basis: float, today_change: float, today_change_percent: float|null, unrealized: float, unrealized_percent: float|null, realized: float, dividends: float, total_return: float}
     */
    public function totals(Portfolio $portfolio): array
    {
        return $this->sumHoldings($this->holdings($portfolio, true));
    }

    /**
     * Totals across all of a user's Portfolios (same shape as totals()).
     *
     * @return array{market_value: float, cost_basis: float, today_change: float, today_change_percent: float|null, unrealized: float, unrealized_percent: float|null, realized: float, dividends: float, total_return: float}
     */
    public function totalsForUser(User $user): array
    {
        $rows = $user->portfolios()->get()
            ->flatMap(fn (Portfolio $portfolio): Collection => $this->holdings($portfolio, true));

        return $this->sumHoldings($rows);
    }

    /**
     * Daily Portfolio value from daily closes (PF-6): for each date in [$from, $to] on which any held stock has a bar,
     * the sum over stocks held at that day's close of shares x the latest close on or before that date.
     * A stock with no close yet is skipped for that date. Dates before the first Transaction are omitted.
     *
     * @return list<array{date: string, value: float}>
     */
    public function valueSeries(Portfolio $portfolio, CarbonInterface $from, CarbonInterface $to): array
    {
        $transactions = self::ordered($portfolio->transactions()->get());

        if ($transactions === []) {
            return [];
        }

        $stockIds = collect($transactions)->pluck('stock_id')->unique()->values()->all();
        $fromDate = $from->toDateString();
        $toDate = $to->toDateString();

        $this->history->ensureMany(Stock::query()->whereIn('id', $stockIds)->get());

        $bars = StockPrice::query()->whereIn('stock_id', $stockIds)->whereDate('date', '<=', $toDate)
            ->orderBy('date')->get(['stock_id', 'date', 'close'])
            ->groupBy('stock_id')
            ->map(fn (Collection $rows) => $rows->mapWithKeys(fn (StockPrice $bar): array => [$bar->date->toDateString() => (string) $bar->close]));

        $dates = $bars->flatMap(fn (Collection $rows) => $rows->keys())
            ->filter(fn (string $date): bool => $date >= $fromDate && $date >= $transactions[0]->traded_on->toDateString())
            ->unique()->sort()->values();

        $series = [];

        foreach ($dates as $date) {
            $value = '0';

            foreach ($stockIds as $stockId) {
                $shares = $this->sharesHeldAt($transactions, $stockId, CarbonImmutable::parse($date));
                $close = $bars->get($stockId)?->filter(fn (string $price, string $barDate): bool => $barDate <= $date)->last();

                if ($shares > 0 && $close !== null) {
                    $value = Decimal::add($value, Decimal::mul($shares, $close));
                }
            }

            $series[] = ['date' => $date, 'value' => Decimal::toFloat($value)];
        }

        return $series;
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array{market_value: float, cost_basis: float, today_change: float, today_change_percent: float|null, unrealized: float, unrealized_percent: float|null, realized: float, dividends: float, total_return: float}
     */
    private function sumHoldings(Collection $rows): array
    {
        $sum = fn (string $key): string => $rows->reduce(fn (string $carry, array $row): string => Decimal::add($carry, $row[$key] ?? 0), '0');

        $marketValue = $rows->reduce(
            fn (string $carry, array $row): string => Decimal::add($carry, $row['market_value'] ?? $row['cost_basis']),
            '0',
        );
        $costBasis = $sum('cost_basis');
        $todayChange = $sum('today_change');
        $unrealized = $sum('unrealized');
        $realized = $sum('realized');
        $dividends = $sum('dividends');
        $previousValue = Decimal::sub($marketValue, $todayChange);

        return [
            'market_value' => Decimal::toFloat($marketValue),
            'cost_basis' => Decimal::toFloat($costBasis),
            'today_change' => Decimal::toFloat($todayChange),
            'today_change_percent' => Decimal::cmp($previousValue, 0) > 0 ? Decimal::toFloat(Decimal::mul(Decimal::div($todayChange, $previousValue), 100)) : null,
            'unrealized' => Decimal::toFloat($unrealized),
            'unrealized_percent' => Decimal::cmp($costBasis, 0) > 0 ? Decimal::toFloat(Decimal::mul(Decimal::div($unrealized, $costBasis), 100)) : null,
            'realized' => Decimal::toFloat($realized),
            'dividends' => Decimal::toFloat($dividends),
            'total_return' => Decimal::toFloat(Decimal::add(Decimal::add($unrealized, $realized), $dividends)),
        ];
    }
}
