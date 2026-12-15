<?php

namespace App\Services\MarketData;

use App\Models\Stock;
use App\Models\SyncRun;
use App\Models\User;
use App\Services\StockData\QuoteProvider;
use App\Services\StockData\StockDataUnavailableException;
use App\Services\StockData\UniverseSource;
use App\Services\StockData\UnknownTickerException;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the Universe in step with the fzn0x/idx list (DATA-1, DATA-2) and the hand-edited LQ45 list (DATA-4),
 * and lets an Admin add a ticker Yahoo knows (DATA-3). It never deletes a stock.
 */
class UniverseSyncService
{
    public function __construct(
        private readonly UniverseSource $source,
        private readonly QuoteProvider $quotes,
        private readonly QuoteRecorder $recorder,
    ) {}

    /**
     * @throws StockDataUnavailableException
     */
    public function sync(SyncRun $run): void
    {
        $issuers = $this->source->issuers();
        $minimum = (int) config('universe.minimum_rows', 100);

        if (count($issuers) < $minimum) {
            throw new StockDataUnavailableException('Universe source returned '.count($issuers)." issuers, fewer than the minimum of {$minimum}. Nothing was changed.");
        }

        DB::transaction(function () use ($issuers, $run): void {
            $existing = Stock::query()->get()->keyBy('ticker');
            $seen = [];

            foreach ($issuers as $issuer) {
                $seen[$issuer->ticker] = true;
                $stock = $existing->get($issuer->ticker);

                if ($stock === null) {
                    Stock::create([
                        'ticker' => $issuer->ticker,
                        'name' => config("universe.lq45.{$issuer->ticker}.name", $issuer->name),
                        'sector' => config("universe.lq45.{$issuer->ticker}.sector"),
                        'is_active' => true,
                    ]);
                    $run->increment('rows_changed');

                    continue;
                }

                // Existing names are kept: the list shouts company names in capitals.
                $stock->fill(['name' => $stock->name ?: $issuer->name, 'is_active' => true]);

                if ($stock->isDirty()) {
                    $stock->save();
                    $run->increment('rows_changed');
                }
            }

            // Missing from the source: Inactive, history kept. Admin-added tickers are never marked Inactive.
            $missing = Stock::query()->where('is_active', true)->whereNull('added_by')->whereNotIn('ticker', array_keys($seen))->pluck('id');

            foreach ($missing->chunk(500) as $ids) {
                $run->increment('rows_changed', Stock::whereIn('id', $ids)->update(['is_active' => false]));
            }

            $this->syncLq45();
        });
    }

    /**
     * Copies the config LQ45 list to stocks.is_lq45.
     */
    public function syncLq45(): void
    {
        $lq45 = array_keys(config('universe.lq45', []));

        Stock::query()->whereIn('ticker', $lq45)->where('is_lq45', false)->update(['is_lq45' => true]);
        Stock::query()->whereNotIn('ticker', $lq45)->where('is_lq45', true)->update(['is_lq45' => false]);
    }

    /**
     * Adds a ticker after Yahoo confirms "{TICKER}.JK" exists.
     *
     * @throws UnknownTickerException when Yahoo does not know the code
     * @throws StockDataUnavailableException when Yahoo cannot be reached
     */
    public function addTicker(string $ticker, User $by): Stock
    {
        $ticker = strtoupper(trim(preg_replace('/\.JK$/i', '', trim($ticker))));

        if (preg_match('/^[A-Z0-9]{1,10}$/', $ticker) !== 1) {
            throw new UnknownTickerException("'{$ticker}' is not a valid ticker code.");
        }

        $quote = $this->quotes->quotes([$ticker])[$ticker] ?? null;

        if ($quote === null) {
            throw new UnknownTickerException("Yahoo does not know {$ticker}.JK.");
        }

        return DB::transaction(function () use ($ticker, $quote, $by): Stock {
            $stock = Stock::firstOrNew(['ticker' => $ticker]);
            $stock->name = $stock->exists ? $stock->name : ($quote->name ?: $ticker);
            $stock->is_active = true;
            $stock->added_by ??= $by->id;
            $stock->is_lq45 = array_key_exists($ticker, config('universe.lq45', []));
            $stock->sector ??= config("universe.lq45.{$ticker}.sector");
            $stock->save();

            $this->recorder->recordStock($stock, $quote);

            return $stock;
        });
    }
}
