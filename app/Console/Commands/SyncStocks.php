<?php

namespace App\Console\Commands;

use App\Models\MarketIndex;
use App\Models\Stock;
use App\Models\StockPrice;
use App\Services\StockData\StockDataProvider;
use App\Services\StockData\StockDataUnavailableException;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

#[Signature('stocks:sync {--ticker=* : Only sync these tickers (skips indices)} {--provider= : Override STOCK_DATA_PROVIDER (demo|yahoo)}')]
class SyncStocks extends Command
{
    protected $description = 'Refresh stock quotes, Indicators, price history and market indices from the data provider';

    public function handle(): int
    {
        if ($override = $this->option('provider')) {
            config(['stockdata.provider' => $override]);
            app()->forgetInstance(StockDataProvider::class);
        }

        $universe = config('universe.tickers');
        $tickers = array_map('strtoupper', $this->option('ticker'));

        if ($unknown = array_diff($tickers, array_keys($universe))) {
            $this->error('Not in the Universe: '.implode(', ', $unknown));

            return self::FAILURE;
        }

        $tickers = $tickers ?: array_keys($universe);
        $provider = app(StockDataProvider::class);

        try {
            foreach ($tickers as $ticker) {
                $this->syncStock($provider, $ticker, $universe[$ticker]);
                $this->line("Synced {$ticker}");
            }

            if (! $this->option('ticker')) {
                foreach (config('universe.indices') as $symbol => $name) {
                    $this->syncIndex($provider, $symbol, $name);
                }
            }
        } catch (StockDataUnavailableException $e) {
            Log::error('stocks:sync aborted: '.$e->getMessage());
            $this->error('Sync aborted: '.$e->getMessage().' Previously stored data was kept.');

            return self::FAILURE;
        }

        $this->info('Sync complete.');

        return self::SUCCESS;
    }

    /**
     * @param  array{name: string, sector?: string|null}  $meta
     */
    private function syncStock(StockDataProvider $provider, string $ticker, array $meta): void
    {
        $existing = Stock::where('ticker', $ticker)->first();
        $latest = $existing?->prices()->max('date');
        $from = $latest ? now()->parse($latest)->addDay() : now()->subYears(5);

        // Provider calls happen outside the transaction; each stock is written atomically.
        $snapshot = $provider->quote($ticker);
        $history = $provider->history($ticker, $from);

        DB::transaction(function () use ($ticker, $meta, $snapshot, $history) {
            $stock = Stock::updateOrCreate(['ticker' => $ticker], [
                'name' => $meta['name'],
                'sector' => $meta['sector'] ?? $snapshot->sector,
                'description' => $snapshot->description,
                'price' => $snapshot->price,
                'previous_close' => $snapshot->previousClose,
                'market_cap' => $snapshot->marketCap,
                'pe_ratio' => $snapshot->peRatio !== null && $snapshot->peRatio > 0 ? $snapshot->peRatio : null,
                'dividend_yield' => $snapshot->dividendYield,
                'revenue_growth' => $snapshot->revenueGrowth,
                'data_date' => $snapshot->dataDate?->toDateString(),
            ]);

            $rows = [];
            foreach ($history as $date => $close) {
                $rows[] = ['stock_id' => $stock->id, 'date' => $date, 'close' => $close];
            }

            foreach (array_chunk($rows, 200) as $chunk) {
                StockPrice::upsert($chunk, ['stock_id', 'date'], ['close']);
            }
        });
    }

    private function syncIndex(StockDataProvider $provider, string $symbol, string $name): void
    {
        $snapshot = $provider->index($symbol);

        if ($snapshot === null) {
            $this->warn("Index {$symbol} not available from this provider; skipped.");

            return;
        }

        MarketIndex::updateOrCreate(['symbol' => $symbol], [
            'name' => $name,
            'value' => $snapshot->value,
            'previous_close' => $snapshot->previousClose,
            'data_date' => $snapshot->dataDate?->toDateString(),
        ]);
        $this->line("Synced {$symbol}");
    }
}
