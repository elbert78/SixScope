<?php

namespace App\Services\MarketData;

use App\Enums\CorporateEventType;
use App\Models\CorporateEvent;
use App\Models\MarketIndex;
use App\Models\RatioSnapshot;
use App\Models\Stock;
use App\Models\StockQuote;
use App\Models\User;
use App\Services\Alerts\AlertEvaluator;
use App\Services\StockData\StockDataUnavailableException;
use App\Services\StockData\TradingView\ScannerRow;
use App\Services\StockData\TradingView\TradingViewScanner;
use App\Services\StockData\UnknownTickerException;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Keeps stocks, stock_quotes, stock_ratios, ratio_snapshots and market_indices current without a scheduler:
 * a request calls ensureFresh(), which fetches one TradingView scanner snapshot when the stored one is older than the
 * TTL and writes it through. The tables are the cache; a failed fetch keeps the stored data and backs off.
 * The scanner's next earnings date and next ex-dividend date (with its amount) become upcoming Corporate Events for the
 * whole Universe, and its last ex-dividend date fills stock_ratios.last_ex_dividend_date. net_income_cagr_3y comes
 * from the Stock page's fundamentals fetch, and a ratio the scanner reports as null keeps its stored value.
 */
class MarketSnapshotService
{
    private const REFRESHED_AT = 'market-snapshot:refreshed-at';

    private const FAILED_AT = 'market-snapshot:failed-at';

    private const ERROR = 'market-snapshot:error';

    private const ROWS = 'market-snapshot:rows';

    private const LOCK = 'market-snapshot:lock';

    private const LOCK_SECONDS = 60;

    /** Seconds the first request waits for another request's refresh when no quotes are stored yet. */
    private const FIRST_LOAD_WAIT_SECONDS = 8;

    /** WIB hour after which a session's as_of is held at its close. */
    private const CLOSE_HOUR = 16;

    /** The scanner delays prices by about ten minutes. */
    private const DELAY_MINUTES = 10;

    /** SQLite binds at most 999 variables in older builds. */
    private const MAX_BINDINGS = 900;

    public function __construct(
        private readonly TradingViewScanner $scanner,
        private readonly AlertEvaluator $alerts,
    ) {}

    /**
     * Refreshes the stored snapshot when it is stale. Never throws: a failure is logged and remembered.
     *
     * @param  bool  $force  ignore the TTL and the failure backoff
     */
    public function ensureFresh(bool $force = false): void
    {
        if (! $force && ! $this->isDue()) {
            return;
        }

        $firstLoad = ! StockQuote::query()->exists();
        $lock = Cache::lock(self::LOCK, self::LOCK_SECONDS);

        try {
            if ($firstLoad || $force) {
                $lock->block(self::FIRST_LOAD_WAIT_SECONDS);
            } elseif (! $lock->get()) {
                return;
            }
        } catch (LockTimeoutException) {
            return;
        }

        try {
            if (! $force && ! $this->isDue()) {
                return;
            }

            $this->refresh();
        } finally {
            $lock->release();
        }
    }

    /**
     * What the Admin sync page shows.
     *
     * @return array{refreshed_at: CarbonImmutable|null, rows: int, failed_at: CarbonImmutable|null, error: string|null}
     */
    public function status(): array
    {
        $refreshed = Cache::get(self::REFRESHED_AT);
        $failed = Cache::get(self::FAILED_AT);

        return [
            'refreshed_at' => $refreshed === null ? null : CarbonImmutable::createFromTimestamp((int) $refreshed),
            'rows' => (int) Cache::get(self::ROWS, 0),
            'failed_at' => $failed === null ? null : CarbonImmutable::createFromTimestamp((int) $failed),
            'error' => Cache::get(self::ERROR),
        ];
    }

    /**
     * Adds a ticker after the scanner confirms the IDX lists it, and stores its quote and ratios.
     *
     * @throws UnknownTickerException when the scanner does not know the code
     * @throws StockDataUnavailableException when the scanner cannot be reached
     */
    public function addTicker(string $ticker, User $by): Stock
    {
        $ticker = strtoupper(trim(preg_replace('/\.JK$/i', '', trim($ticker))));

        if (preg_match('/^[A-Z0-9]{1,10}$/', $ticker) !== 1) {
            throw new UnknownTickerException("'{$ticker}' is not a valid ticker code.");
        }

        $row = $this->scanner->symbols(["IDX:{$ticker}"])[$ticker] ?? null;

        if ($row === null || $row->price === null) {
            throw new UnknownTickerException("TradingView does not know {$ticker}.");
        }

        return DB::transaction(function () use ($ticker, $row, $by): Stock {
            $this->writeStocks([$ticker => $row]);

            $stock = Stock::query()->where('ticker', $ticker)->firstOrFail();
            $stock->added_by ??= $by->id;
            $stock->save();

            return $stock;
        });
    }

    private function isDue(): bool
    {
        $now = now()->getTimestamp();
        $refreshed = Cache::get(self::REFRESHED_AT);
        $failed = Cache::get(self::FAILED_AT);

        if ($refreshed !== null && $now - (int) $refreshed < (int) config('stockdata.tradingview.ttl_seconds', 120)) {
            return false;
        }

        return $failed === null || $now - (int) $failed >= (int) config('stockdata.tradingview.failure_backoff_seconds', 60);
    }

    private function refresh(): void
    {
        try {
            $stocks = $this->scanner->stocks();

            if ($stocks === []) {
                throw new StockDataUnavailableException('The TradingView scanner returned no stocks.');
            }

            $indices = $this->fetchIndices();

            DB::transaction(function () use ($stocks, $indices): void {
                $this->writeStocks($stocks, deactivateMissing: count($stocks) >= (int) config('stockdata.tradingview.complete_rows', 500));
                $this->writeIndices($indices);
            });
        } catch (Throwable $e) {
            Log::warning('Market data refresh failed: '.$e->getMessage());
            Cache::forever(self::FAILED_AT, now()->getTimestamp());
            Cache::forever(self::ERROR, $e->getMessage());

            return;
        }

        Cache::forever(self::REFRESHED_AT, now()->getTimestamp());
        Cache::forever(self::ROWS, count($stocks));
        Cache::forget(self::FAILED_AT);
        Cache::forget(self::ERROR);

        try {
            $this->alerts->evaluateAfterQuoteRefresh();
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Indices are optional: when the scanner cannot answer for them the stock snapshot is still written.
     *
     * @return array<string, ScannerRow> keyed by index symbol such as "^JKSE"
     */
    private function fetchIndices(): array
    {
        $symbols = (array) config('universe.index_symbols', []);

        try {
            $rows = $this->scanner->symbols(array_values($symbols));
        } catch (StockDataUnavailableException $e) {
            Log::warning('Index refresh failed: '.$e->getMessage());

            return [];
        }

        $indices = [];

        foreach ($symbols as $indexSymbol => $tradingViewSymbol) {
            $row = $rows[strtoupper(Str::afterLast($tradingViewSymbol, ':'))] ?? null;

            if ($row !== null && $row->price !== null) {
                $indices[$indexSymbol] = $row;
            }
        }

        return $indices;
    }

    /**
     * @param  array<string, ScannerRow>  $rows  keyed by ticker
     */
    private function writeStocks(array $rows, bool $deactivateMissing = false): void
    {
        $now = CarbonImmutable::now();
        $existing = Stock::query()->get(['id', 'ticker', 'name', 'sector', 'industry', 'market_cap', 'added_by', 'is_active'])->keyBy('ticker');
        $lq45 = (array) config('universe.lq45', []);
        $stockRows = [];
        $asOfByTicker = [];

        foreach ($rows as $ticker => $row) {
            if (preg_match('/^[A-Z0-9]{1,10}$/', $ticker) !== 1 || $row->price === null) {
                continue;
            }

            $old = $existing->get($ticker);
            [$asOf, $dataDate] = $this->asOf($row, $now);
            $asOfByTicker[$ticker] = [$asOf, $dataDate];

            $stockRows[] = [
                'ticker' => $ticker,
                'name' => $old?->name ?: ($lq45[$ticker]['name'] ?? $row->name ?? $ticker),
                'sector' => $row->sector ?? $old?->sector,
                'industry' => $row->industry ?? $old?->industry,
                'market_cap' => $row->marketCap ?? $old?->market_cap,
                'price' => $row->price,
                'previous_close' => $row->previousClose,
                'data_date' => $dataDate,
                'as_of' => $asOf,
                'is_active' => true,
                'is_lq45' => array_key_exists($ticker, $lq45),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $this->upsert('stocks', $stockRows, ['ticker'], ['name', 'sector', 'industry', 'market_cap', 'price', 'previous_close', 'data_date', 'as_of', 'is_active', 'is_lq45', 'updated_at']);

        $ids = Stock::query()->whereIn('ticker', array_keys($asOfByTicker))->pluck('id', 'ticker');
        $oldRatios = DB::table('stock_ratios')->whereIn('stock_id', $ids->values())->get()->keyBy('stock_id');

        $quoteRows = [];
        $ratioRows = [];
        $ratioColumns = [];
        $snapshotRows = [];

        foreach ($asOfByTicker as $ticker => [$asOf, $dataDate]) {
            $row = $rows[$ticker];
            $stockId = $ids[$ticker];

            $quoteRows[] = [
                'stock_id' => $stockId,
                'price' => $row->price,
                'open' => $row->open,
                'high' => $row->high,
                'low' => $row->low,
                'volume' => $row->volume === null ? null : (int) $row->volume,
                'value' => $row->value,
                'previous_close' => $row->previousClose,
                'as_of' => $asOf,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $ratios = $this->ratios($row, $oldRatios->get($stockId));
            $ratioColumns = array_keys($ratios);
            $ratioRows[] = ['stock_id' => $stockId, 'as_of' => $asOf, 'created_at' => $now, 'updated_at' => $now] + $ratios;
            $snapshotRows[] = ['stock_id' => $stockId, 'date' => $dataDate] + array_intersect_key($ratios, array_flip(RatioSnapshot::COLUMNS));
        }

        $this->upsert('stock_quotes', $quoteRows, ['stock_id'], ['price', 'open', 'high', 'low', 'volume', 'value', 'previous_close', 'as_of', 'updated_at']);
        $this->upsert('stock_ratios', $ratioRows, ['stock_id'], [...$ratioColumns, 'as_of', 'updated_at']);
        $this->upsert('ratio_snapshots', $snapshotRows, ['stock_id', 'date'], RatioSnapshot::COLUMNS);

        $this->writeEvents($rows, $ids->all());

        if ($deactivateMissing) {
            // Missing from the scanner: Inactive, history kept. Admin-added tickers are never marked Inactive.
            Stock::query()->where('is_active', true)->whereNull('added_by')->whereNotIn('ticker', array_keys($asOfByTicker))
                ->orderBy('id')->pluck('id')->chunk(500)
                ->each(fn ($chunk) => Stock::whereIn('id', $chunk)->update(['is_active' => false]));
        }
    }

    /**
     * Upcoming earnings and ex-dividend dates from the scanner. A stock with an upcoming date has its other upcoming events of
     * that type replaced (an ex-dividend date without an amount only); a stock the scanner has no date for keeps what it has.
     * Only the differences are written, so a refresh that changes nothing writes nothing.
     *
     * @param  array<string, ScannerRow>  $rows  keyed by ticker
     * @param  array<string, int>  $ids  stock ids keyed by ticker
     */
    private function writeEvents(array $rows, array $ids): void
    {
        $today = CarbonImmutable::now(TradingCalendar::TIMEZONE)->toDateString();
        $earningsType = CorporateEventType::Earnings->value;
        $dividendType = CorporateEventType::Dividend->value;
        $wanted = [];

        foreach ($ids as $ticker => $stockId) {
            $row = $rows[$ticker] ?? null;

            if ($row === null) {
                continue;
            }

            if ($row->nextEarningsDate !== null && $row->nextEarningsDate >= $today) {
                $wanted[$stockId][$earningsType] = ['date' => $row->nextEarningsDate, 'amount' => null];
            }

            if ($row->nextExDividendDate !== null && $row->nextExDividendDate >= $today) {
                $wanted[$stockId][$dividendType] = ['date' => $row->nextExDividendDate, 'amount' => $row->nextDividendAmount];
            }
        }

        if ($wanted === []) {
            return;
        }

        $now = CarbonImmutable::now();
        $insert = [];
        $delete = [];

        foreach (array_chunk(array_keys($wanted), self::MAX_BINDINGS) as $stockIds) {
            $existing = CorporateEvent::query()
                ->whereIn('stock_id', $stockIds)->whereIn('type', [$earningsType, $dividendType])->where('date', '>=', $today)
                ->get(['id', 'stock_id', 'type', 'date', 'amount'])
                ->groupBy(fn (CorporateEvent $event): string => $event->stock_id.'|'.$event->type->value);

            foreach ($stockIds as $stockId) {
                foreach ($wanted[$stockId] as $type => $event) {
                    $found = false;

                    foreach ($existing->get($stockId.'|'.$type, []) as $current) {
                        if ($current->date->toDateString() === $event['date']) {
                            $found = true;

                            if ($type === $dividendType && $current->amount === null && $event['amount'] !== null) {
                                CorporateEvent::query()->whereKey($current->id)->update(['amount' => $event['amount'], 'updated_at' => $now]);
                            }
                        } elseif ($type === $earningsType || $current->amount === null) {
                            $delete[] = $current->id;
                        }
                    }

                    if (! $found) {
                        $insert[] = ['stock_id' => $stockId, 'type' => $type, 'date' => $event['date'], 'amount' => $event['amount'], 'ratio' => null, 'created_at' => $now, 'updated_at' => $now];
                    }
                }
            }
        }

        foreach (array_chunk($delete, self::MAX_BINDINGS) as $chunk) {
            CorporateEvent::query()->whereKey($chunk)->delete();
        }

        $this->upsert('corporate_events', $insert, ['stock_id', 'type', 'date'], ['amount', 'updated_at']);
    }

    /**
     * The stored ratio columns with the scanner's non-null values on top.
     *
     * @return array<string, float|int|string|null>
     */
    private function ratios(ScannerRow $row, ?object $old): array
    {
        $values = ['price' => $row->price, 'market_cap' => $row->marketCap, ...$row->ratios, 'last_ex_dividend_date' => $row->lastExDividendDate];
        $pe = $row->ratios['pe'] ?? null;
        $values['earnings_yield'] = $pe !== null && $pe > 0 ? round(100 / $pe, 4) : null;

        // A payout of 0 beside a positive yield is the scanner missing the figure, not a real zero.
        if (($values['payout_ratio'] ?? null) == 0 && ($values['dividend_yield'] ?? 0) > 0) {
            $values['payout_ratio'] = null;
        }

        if (isset($values['avg_volume_3m'])) {
            $values['avg_volume_3m'] = (int) round($values['avg_volume_3m']);
        }

        $merged = [];

        foreach ($values as $column => $value) {
            $merged[$column] = $value ?? ($old->{$column} ?? null);
        }

        return $merged;
    }

    /**
     * @param  array<string, ScannerRow>  $rows  keyed by index symbol such as "^JKSE"
     */
    private function writeIndices(array $rows): void
    {
        $now = CarbonImmutable::now();

        foreach ($rows as $symbol => $row) {
            [$asOf, $dataDate] = $this->asOf($row, $now);

            $index = MarketIndex::firstOrNew(['symbol' => $symbol]);
            $index->forceFill([
                'name' => $index->name ?: config("universe.indices.{$symbol}", $symbol),
                'value' => $row->price,
                'previous_close' => $row->previousClose,
                'data_date' => $dataDate,
                'as_of' => $asOf,
            ])->save();
        }
    }

    /**
     * The scanner has no per-row timestamp: as_of is now minus its ten-minute delay, held at the close of the
     * session the row belongs to (its `time` column) so an evening or weekend refresh keeps the closing time.
     *
     * @return array{0: CarbonImmutable, 1: string} as_of and the Trading Day it belongs to (WIB date)
     */
    private function asOf(ScannerRow $row, CarbonImmutable $now): array
    {
        $asOf = $now->subMinutes(self::DELAY_MINUTES);

        if ($row->sessionStart !== null) {
            $session = $row->sessionStart->setTimezone(TradingCalendar::TIMEZONE)->startOfDay();
            $asOf = $asOf->min($session->setTime(self::CLOSE_HOUR, 0));
        }

        return [$asOf->setTimezone((string) config('app.timezone')), $asOf->setTimezone(TradingCalendar::TIMEZONE)->toDateString()];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  list<string>  $uniqueBy
     * @param  list<string>  $update
     */
    private function upsert(string $table, array $rows, array $uniqueBy, array $update): void
    {
        if ($rows === []) {
            return;
        }

        $update = array_values(array_diff($update, $uniqueBy));

        foreach (array_chunk($rows, max(1, intdiv(self::MAX_BINDINGS, count($rows[0])))) as $chunk) {
            DB::table($table)->upsert($chunk, $uniqueBy, $update);
        }
    }
}
