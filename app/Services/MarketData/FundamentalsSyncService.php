<?php

namespace App\Services\MarketData;

use App\Enums\CorporateEventType;
use App\Models\CorporateEvent;
use App\Models\FinancialStatement;
use App\Models\RatioSnapshot;
use App\Models\Stock;
use App\Models\StockOwnership;
use App\Models\StockRatio;
use App\Models\SyncRun;
use App\Services\StockData\Fundamentals;
use App\Services\StockData\FundamentalsProvider;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The nightly fundamentals sync (DATA-8): per stock it upserts Ratios, ownership, statements, the next earnings and
 * ex-dividend dates and the Yahoo sector and industry (DATA-5), keeps the legacy `stocks` Ratio columns current,
 * and writes the Ratio Snapshot of the Trading Day. Stocks already synced today are skipped, so an interrupted run
 * resumes where it stopped. A stock the provider has no data for is skipped.
 */
class FundamentalsSyncService
{
    public function __construct(
        private readonly FundamentalsProvider $provider,
        private readonly TradingCalendar $calendar,
    ) {}

    /**
     * @param  list<string>  $tickers  only these stocks when not empty
     * @param  bool  $force  resync stocks already synced today
     */
    public function sync(SyncRun $run, array $tickers = [], bool $force = false): void
    {
        $today = $this->calendar->today();
        $snapshotDate = $this->calendar->isTradingDay($today) ? $today : $this->calendar->previousTradingDay($today);
        $startOfToday = CarbonImmutable::parse($today->toDateString(), TradingCalendar::TIMEZONE)->setTimezone((string) config('app.timezone'));

        $stocks = Stock::query()->active()
            ->when($tickers !== [], fn ($query) => $query->whereIn('ticker', $tickers))
            ->with('ratios')
            ->orderBy('id')->get();

        foreach ($stocks as $stock) {
            if (! $force && $stock->ratios?->as_of !== null && $stock->ratios->as_of >= $startOfToday) {
                continue;
            }

            $data = $this->provider->fundamentals($stock->ticker);

            if ($data === null) {
                continue;
            }

            DB::transaction(function () use ($stock, $data, $today, $snapshotDate): void {
                $this->store($stock, $data, $today, $snapshotDate);
            });

            $run->increment('rows_changed');
        }
    }

    private function store(Stock $stock, Fundamentals $data, CarbonImmutable $today, CarbonImmutable $snapshotDate): void
    {
        $ratios = StockRatio::updateOrCreate(['stock_id' => $stock->id], $data->ratios + ['as_of' => now()]);

        StockOwnership::updateOrCreate(['stock_id' => $stock->id], $data->ownership + ['as_of' => now()]);

        $this->storeStatements($stock, $data);
        $this->storeEvents($stock, $data, $today);

        // The legacy columns the Screener, Compare and Home still read; a later step moves them to stock_ratios.
        $stock->forceFill([
            'sector' => $data->sector ?? $stock->sector,
            'industry' => $data->industry ?? $stock->industry,
            'description' => $data->description ?? $stock->description,
            'market_cap' => $ratios->market_cap ?? $stock->market_cap,
            'pe_ratio' => $ratios->pe,
            'pb_ratio' => $ratios->pbv,
            'dividend_yield' => $ratios->dividend_yield,
            'revenue_growth' => $ratios->revenue_growth,
        ])->save();

        RatioSnapshot::updateOrCreate(
            ['stock_id' => $stock->id, 'date' => $snapshotDate->toDateString()],
            $ratios->only(RatioSnapshot::COLUMNS),
        );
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
     * Keeps one upcoming earnings date and one upcoming ex-dividend date. A dividend the daily sync already recorded
     * (with its amount) for the same date stays untouched.
     */
    private function storeEvents(Stock $stock, Fundamentals $data, CarbonImmutable $today): void
    {
        $this->replaceUpcoming($stock, CorporateEventType::Earnings, $data->nextEarningsDate, $today);
        $this->replaceUpcoming($stock, CorporateEventType::Dividend, $data->nextExDividendDate, $today);
    }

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
