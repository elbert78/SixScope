<?php

namespace App\Services\Portfolio;

use App\Enums\DividendStatus;
use App\Enums\TransactionType;
use App\Models\Portfolio;
use App\Models\PortfolioDividend;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Decimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Write side of Portfolios (PF-1, PF-2, PF-3, PF-5). Every change to Transactions is validated against the whole
 * holding timeline of the stock (a back-dated buy, edit or delete must not leave a sell uncovered) and then
 * reconciles the stock's Expected Dividends.
 */
class PortfolioService
{
    public function __construct(
        private readonly PortfolioCalculator $calculator,
        private readonly ExpectedDividendService $dividends,
    ) {}

    /**
     * @param  array{name: string, buy_fee_pct?: numeric|null, sell_fee_pct?: numeric|null, dividend_tax_pct?: numeric|null}  $data
     */
    public function create(User $user, array $data): Portfolio
    {
        return $user->portfolios()->create($this->validatedPortfolio($data));
    }

    /**
     * Changing the dividend tax rate does not touch existing dividend rows; edit those by hand (PF-5).
     *
     * @param  array{name?: string, buy_fee_pct?: numeric|null, sell_fee_pct?: numeric|null, dividend_tax_pct?: numeric|null}  $data
     */
    public function update(Portfolio $portfolio, array $data): Portfolio
    {
        $portfolio->update($this->validatedPortfolio($data + $portfolio->only(['name'])));

        return $portfolio;
    }

    /**
     * PF-2, PF-3. Rejects a sell larger than the holding on its date, and any back-dated Transaction that would
     * make a later sell exceed the holding.
     *
     * @param  array{stock_id: int, type: TransactionType|string, traded_on: string, lots: int, price: numeric, fee?: numeric|null, notes?: string|null}  $data
     */
    public function recordTransaction(Portfolio $portfolio, array $data): Transaction
    {
        $attributes = $this->validatedTransaction($data);
        $transaction = new Transaction($attributes);
        $transaction->portfolio_id = $portfolio->id;
        $transaction->setRelation('portfolio', $portfolio);

        return DB::transaction(function () use ($portfolio, $transaction): Transaction {
            $this->assertNoShortfall($portfolio, $transaction->stock_id, $transaction, null);
            $transaction->save();
            $this->dividends->reconcile($portfolio, $transaction->stock_id);

            return $transaction;
        });
    }

    /**
     * @param  array{stock_id?: int, type?: TransactionType|string, traded_on?: string, lots?: int, price?: numeric, fee?: numeric|null, notes?: string|null}  $data
     */
    public function updateTransaction(Transaction $transaction, array $data): Transaction
    {
        $portfolio = $transaction->portfolio;
        $oldStockId = $transaction->stock_id;
        $attributes = $this->validatedTransaction($data + $transaction->only(['stock_id', 'type', 'traded_on', 'lots', 'price', 'fee', 'notes']));

        return DB::transaction(function () use ($portfolio, $transaction, $attributes, $oldStockId): Transaction {
            $updated = $transaction->replicate();
            $updated->id = $transaction->id;
            $updated->fill($attributes);

            $this->assertNoShortfall($portfolio, $updated->stock_id, $updated, $transaction->id);

            if ($oldStockId !== $updated->stock_id) {
                $this->assertNoShortfall($portfolio, $oldStockId, null, $transaction->id);
            }

            $transaction->fill($attributes)->save();

            foreach (array_unique([$oldStockId, $transaction->stock_id]) as $stockId) {
                $this->dividends->reconcile($portfolio, $stockId);
            }

            return $transaction;
        });
    }

    public function deleteTransaction(Transaction $transaction): void
    {
        $portfolio = $transaction->portfolio;

        DB::transaction(function () use ($portfolio, $transaction): void {
            $this->assertNoShortfall($portfolio, $transaction->stock_id, null, $transaction->id);
            $transaction->delete();
            $this->dividends->reconcile($portfolio, $transaction->stock_id);
        });
    }

    /**
     * The user's edit of an Expected Dividend (PF-5): per-share amount and/or shares; gross, tax (at the
     * Portfolio's rate unless $tax is given) and net are recomputed and the row becomes Edited.
     *
     * @param  array{shares?: int, amount_per_share?: numeric, tax?: numeric}  $data
     */
    public function updateDividend(PortfolioDividend $dividend, array $data): PortfolioDividend
    {
        $validated = Validator::make($data, [
            'shares' => ['sometimes', 'integer', 'min:0'],
            'amount_per_share' => ['sometimes', 'numeric', 'min:0'],
            'tax' => ['sometimes', 'numeric', 'min:0'],
        ])->validate();

        $shares = $validated['shares'] ?? $dividend->shares;
        $amount = $validated['amount_per_share'] ?? $dividend->amount_per_share;
        $gross = Decimal::round(Decimal::mul($shares, $amount), 2);
        $tax = isset($validated['tax'])
            ? Decimal::round($validated['tax'], 2)
            : Decimal::round(Decimal::div(Decimal::mul($gross, $dividend->portfolio->dividend_tax_pct), 100), 2);

        $dividend->update([
            'shares' => $shares,
            'amount_per_share' => $amount,
            'gross' => $gross,
            'tax' => $tax,
            'net' => Decimal::sub($gross, $tax),
            'status' => DividendStatus::Edited,
        ]);

        return $dividend;
    }

    /**
     * Soft-deletes the entry; the sync will not re-create it.
     */
    public function deleteDividend(PortfolioDividend $dividend): void
    {
        $dividend->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function validatedPortfolio(array $data): array
    {
        $fee = ['nullable', 'numeric', 'min:0', 'max:100'];

        $validated = Validator::make($data, [
            'name' => ['required', 'string', 'max:100'],
            'buy_fee_pct' => $fee,
            'sell_fee_pct' => $fee,
            'dividend_tax_pct' => $fee,
        ])->validate();

        return array_filter($validated, fn ($value): bool => $value !== null);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function validatedTransaction(array $data): array
    {
        if ($data['type'] instanceof TransactionType) {
            $data['type'] = $data['type']->value;
        }

        if ($data['traded_on'] instanceof \DateTimeInterface) {
            $data['traded_on'] = $data['traded_on']->format('Y-m-d');
        }

        $validated = Validator::make($data, [
            'stock_id' => ['required', 'integer', Rule::exists('stocks', 'id')],
            'type' => ['required', Rule::enum(TransactionType::class)],
            'traded_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'lots' => ['required', 'integer', 'min:1'],
            'price' => ['required', 'numeric', 'gt:0'],
            'fee' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ])->validate();

        return $validated + ['fee' => null, 'notes' => null];
    }

    /**
     * Replays the stock's Transactions with $with added/replaced and $withoutId removed, and throws on the first
     * date where a sell exceeds the shares held.
     */
    private function assertNoShortfall(Portfolio $portfolio, int $stockId, ?Transaction $with, ?int $withoutId): void
    {
        $transactions = $portfolio->transactions()->where('stock_id', $stockId)
            ->when($withoutId !== null, fn ($query) => $query->whereKeyNot($withoutId))
            ->get();

        if ($with !== null) {
            $transactions->push($with);
        }

        $held = 0;

        foreach (PortfolioCalculator::ordered($transactions) as $transaction) {
            $held += $transaction->type === TransactionType::Buy ? $transaction->shares() : -$transaction->shares();

            if ($held < 0) {
                throw SellExceedsHoldingException::on($stockId, $transaction->traded_on->toDateString(), $transaction->shares(), $held + $transaction->shares());
            }
        }
    }
}
