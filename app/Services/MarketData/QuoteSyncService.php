<?php

namespace App\Services\MarketData;

use App\Models\MarketIndex;
use App\Models\Stock;
use App\Models\SyncRun;
use App\Services\Alerts\AlertEvaluator;
use App\Services\StockData\QuoteProvider;
use Illuminate\Support\Facades\DB;

/**
 * Refreshes the Quote of every active stock and both indices (DATA-6, DATA-15).
 */
class QuoteSyncService
{
    public function __construct(
        private readonly QuoteProvider $provider,
        private readonly QuoteRecorder $recorder,
        private readonly AlertEvaluator $alerts,
    ) {}

    /**
     * @param  list<string>  $tickers  only these stocks (skips indices) when not empty
     */
    public function sync(SyncRun $run, array $tickers = []): void
    {
        $stocks = Stock::query()->active()
            ->when($tickers !== [], fn ($query) => $query->whereIn('ticker', $tickers))
            ->get()->keyBy('ticker');

        $indices = $tickers === [] ? MarketIndex::query()->whereIn('symbol', array_keys(config('universe.indices')))->get()->keyBy('symbol') : collect();

        foreach (array_keys(config('universe.indices')) as $symbol) {
            if ($tickers === [] && ! $indices->has($symbol)) {
                $indices[$symbol] = MarketIndex::create(['symbol' => $symbol, 'name' => config("universe.indices.{$symbol}")]);
            }
        }

        $symbols = [...$stocks->keys()->all(), ...$indices->keys()->all()];
        $batchSize = max(1, (int) config('stockdata.yahoo.quote_batch_size', 50));

        // One provider call per batch; each batch is written atomically and kept even if a later batch fails.
        foreach (array_chunk($symbols, $batchSize) as $batch) {
            $quotes = $this->provider->quotes($batch);

            DB::transaction(function () use ($quotes, $stocks, $indices, $run): void {
                foreach ($quotes as $symbol => $quote) {
                    if ($stock = $stocks->get($symbol)) {
                        $this->recorder->recordStock($stock, $quote);
                    } elseif ($index = $indices->get($symbol)) {
                        $this->recorder->recordIndex($index, $quote);
                    } else {
                        continue;
                    }

                    $run->increment('rows_changed');
                }
            });
        }

        // ALT-2: check Alerts after every Quote sync (batches kept from a failed run are not evaluated).
        $this->alerts->evaluateAfterQuoteSync();
    }
}
