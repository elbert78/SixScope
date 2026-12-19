<?php

namespace App\Services\MarketData;

use App\Enums\CorporateEventType;
use App\Models\CorporateEvent;
use App\Models\FinancialStatement;
use App\Models\Stock;
use App\Models\StockOwnership;
use App\Models\StockRatio;
use App\Services\StockData\Fundamentals;
use App\Services\StockData\FundamentalsProvider;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Yahoo fundamentals on request, with no scheduler: when a Stock page opens and the stock's ownership row is older than
 * 24 hours (or missing), ensureFresh() fetches statements, ownership, the description, the next earnings and ex-dividend
 * dates and the long-run ratios from Yahoo and writes them through. Other Ratios, Market Cap, sector and industry
 * belong to MarketSnapshotService and are never written here. A failed fetch is logged and remembered for a while:
 * the stored data is kept and nothing is thrown.
 */
class StockFundamentalsService
{
    public function __construct(
        private readonly FundamentalsProvider $provider,
        private readonly TradingCalendar $calendar,
    ) {}

    /**
     * @return bool whether Yahoo was called
     */
    public function ensureFresh(Stock $stock): bool
    {
        if (! config('stockdata.live_refresh')) {
            return false;
        }

        $marker = 'fundamentals:failed:'.$stock->id;
        $syncedAt = StockOwnership::query()->where('stock_id', $stock->id)->value('as_of');

        if (($syncedAt !== null && CarbonImmutable::parse($syncedAt)->gt(now()->subHours((int) config('stockdata.history.fundamentals_hours', 24)))) || Cache::has($marker)) {
            return false;
        }

        try {
            $data = $this->provider->fundamentals($stock->ticker);

            if ($data === null) {
                throw new \RuntimeException('Yahoo has no fundamentals for this stock.');
            }

            DB::transaction(function () use ($stock, $data): void {
                $this->store($stock, $data, $this->calendar->today());
            });
        } catch (Throwable $e) {
            Log::warning("Fundamentals fetch failed for {$stock->ticker}: ".$e->getMessage());
            Cache::put($marker, true, (int) config('stockdata.history.fundamentals_failure_seconds', 1800));

            return true;
        }

        $stock->unsetRelation('ownership');
        $stock->unsetRelation('ratios');

        return true;
    }

    private function store(Stock $stock, Fundamentals $data, CarbonImmutable $today): void
    {
        $this->storeLongRunRatios($stock, $data);

        StockOwnership::updateOrCreate(['stock_id' => $stock->id], $data->ownership + ['as_of' => now()]);

        $this->storeStatements($stock, $data);
        $this->replaceUpcoming($stock, CorporateEventType::Earnings, $data->nextEarningsDate, $today);
        $this->replaceUpcoming($stock, CorporateEventType::Dividend, $data->nextExDividendDate, $today);

        $stock->forceFill(['description' => $data->description ?? $stock->description])->save();
    }

    /**
     * The two Ratios the market snapshot cannot supply (3-year net income CAGR and, as a fallback, the last ex-dividend date).
     */
    private function storeLongRunRatios(Stock $stock, Fundamentals $data): void
    {
        $ratios = StockRatio::firstOrNew(['stock_id' => $stock->id]);
        $ratios->fill(array_filter(Arr::only($data->ratios, ['net_income_cagr_3y', 'last_ex_dividend_date']), fn ($value): bool => $value !== null));
        $ratios->as_of ??= now();
        $ratios->save();
    }

    private function storeStatements(Stock $stock, Fundamentals $data): void
    {
        $now = now();
        $rows = array_map(fn (array $row): array => $row + ['stock_id' => $stock->id, 'created_at' => $now, 'updated_at' => $now], $data->statements);

        foreach (array_chunk($rows, 200) as $chunk) {
            FinancialStatement::upsert($chunk, ['stock_id', 'statement', 'period', 'period_end', 'line_item'], ['value', 'updated_at']);
        }
    }

    /**
     * Keeps one upcoming date of the type. A dividend that already has an amount stays untouched.
     */
    private function replaceUpcoming(Stock $stock, CorporateEventType $type, ?string $date, CarbonImmutable $today): void
    {
        $upcoming = $date !== null && $date >= $today->toDateString() ? $date : null;

        // Earlier guesses that moved, and amount-less ex-dividend dates that Yahoo no longer reports.
        CorporateEvent::query()
            ->where('stock_id', $stock->id)->where('type', $type->value)
            ->where('date', '>=', $today->toDateString())
            ->when($upcoming !== null, fn ($query) => $query->where('date', '!=', $upcoming))
            ->when($type === CorporateEventType::Dividend, fn ($query) => $query->whereNull('amount'))
            ->delete();

        if ($upcoming !== null) {
            CorporateEvent::firstOrCreate(['stock_id' => $stock->id, 'type' => $type->value, 'date' => $upcoming]);
        }
    }
}
