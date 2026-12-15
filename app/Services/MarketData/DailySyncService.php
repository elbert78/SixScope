<?php

namespace App\Services\MarketData;

use App\Enums\CorporateEventType;
use App\Models\CorporateEvent;
use App\Models\IndexPrice;
use App\Models\IntradayPoint;
use App\Models\MarketIndex;
use App\Models\Stock;
use App\Models\StockPrice;
use App\Models\SyncRun;
use App\Models\TradingDay;
use App\Services\Portfolio\ExpectedDividendService;
use App\Services\StockData\PriceHistory;
use App\Services\StockData\PriceHistoryProvider;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Stores the day's OHLCV bar of every stock and index plus dividend and split events (DATA-7),
 * backfills 5 years for a stock with no bars, records weekdays Yahoo has no bar for as non-trading (DATA-9),
 * and deletes old Intraday Points (DATA-15). Stocks that are already up to date are skipped, so an
 * interrupted run resumes where it stopped.
 */
class DailySyncService
{
    /** Closing time after which a missing bar for today means IDX did not trade. */
    private const MARK_NON_TRADING_AFTER_HOUR = 16;

    public function __construct(
        private readonly PriceHistoryProvider $provider,
        private readonly TradingCalendar $calendar,
        private readonly ExpectedDividendService $expectedDividends,
    ) {}

    /**
     * @param  list<string>  $tickers  only these stocks (skips indices) when not empty
     */
    public function sync(SyncRun $run, array $tickers = []): void
    {
        $today = $this->calendar->today();
        $expected = $this->calendar->isTradingDay($today) ? $today : $this->calendar->previousTradingDay($today);
        $fetched = 0;
        $withTodayBar = 0;

        $stocks = Stock::query()->active()
            ->when($tickers !== [], fn ($query) => $query->whereIn('ticker', $tickers))
            ->orderBy('id')->get();

        foreach ($stocks as $stock) {
            $latest = $this->latestDate($stock->prices()->max('date'));

            if ($latest !== null && $latest >= $expected->toDateString()) {
                $withTodayBar += $latest === $today->toDateString() ? 1 : 0;

                continue;
            }

            $history = $this->provider->daily($stock->ticker, $this->rangeFor($latest, $today));

            if ($history === null) {
                continue;
            }

            $fetched++;
            $withTodayBar += $this->hasBarOn($history, $today) ? 1 : 0;
            $this->storeStock($run, $stock, $history);
        }

        if ($tickers === []) {
            foreach (config('universe.indices') as $symbol => $name) {
                $index = MarketIndex::firstOrCreate(['symbol' => $symbol], ['name' => $name]);
                $latest = $this->latestDate($index->prices()->max('date'));

                if ($latest !== null && $latest >= $expected->toDateString()) {
                    $withTodayBar += $latest === $today->toDateString() ? 1 : 0;

                    continue;
                }

                $history = $this->provider->daily($symbol, $this->rangeFor($latest, $today));

                if ($history === null) {
                    continue;
                }

                $fetched++;
                $withTodayBar += $this->hasBarOn($history, $today) ? 1 : 0;
                $this->storeIndex($run, $index, $history);
            }

            $this->recordNonTradingDay($today, $fetched, $withTodayBar);
        }

        $this->pruneIntradayPoints($today);
        $this->expectedDividends->syncAll();
    }

    private function latestDate(?string $date): ?string
    {
        return $date === null ? null : substr($date, 0, 10);
    }

    private function rangeFor(?string $latestDate, CarbonImmutable $today): string
    {
        if ($latestDate === null) {
            return (string) config('stockdata.yahoo.backfill_range', '5y');
        }

        $gap = CarbonImmutable::parse($latestDate)->diffInDays($today);

        return match (true) {
            $gap <= 5 => '5d',
            $gap <= 28 => '1mo',
            $gap <= 85 => '3mo',
            $gap <= 360 => '1y',
            default => (string) config('stockdata.yahoo.backfill_range', '5y'),
        };
    }

    private function hasBarOn(PriceHistory $history, CarbonImmutable $date): bool
    {
        foreach ($history->bars as $bar) {
            if ($bar->date === $date->toDateString()) {
                return true;
            }
        }

        return false;
    }

    private function storeStock(SyncRun $run, Stock $stock, PriceHistory $history): void
    {
        DB::transaction(function () use ($run, $stock, $history): void {
            $rows = array_map(fn ($bar) => [
                'stock_id' => $stock->id,
                'date' => $bar->date,
                'open' => $bar->open,
                'high' => $bar->high,
                'low' => $bar->low,
                'close' => $bar->close,
                'volume' => $bar->volume,
            ], $history->bars);

            foreach (array_chunk($rows, 200) as $chunk) {
                StockPrice::upsert($chunk, ['stock_id', 'date'], ['open', 'high', 'low', 'close', 'volume']);
            }

            $this->storeEvents($stock, $history);
            $run->increment('rows_changed', count($rows));
        });
    }

    private function storeIndex(SyncRun $run, MarketIndex $index, PriceHistory $history): void
    {
        DB::transaction(function () use ($run, $index, $history): void {
            $rows = array_map(fn ($bar) => [
                'market_index_id' => $index->id,
                'date' => $bar->date,
                'open' => $bar->open,
                'high' => $bar->high,
                'low' => $bar->low,
                'close' => $bar->close,
                'volume' => $bar->volume,
            ], $history->bars);

            foreach (array_chunk($rows, 200) as $chunk) {
                IndexPrice::upsert($chunk, ['market_index_id', 'date'], ['open', 'high', 'low', 'close', 'volume']);
            }

            $run->increment('rows_changed', count($rows));
        });
    }

    private function storeEvents(Stock $stock, PriceHistory $history): void
    {
        $rows = [];

        foreach ($history->dividends as $date => $amount) {
            $rows[] = ['stock_id' => $stock->id, 'type' => CorporateEventType::Dividend->value, 'date' => $date, 'amount' => $amount, 'ratio' => null];
        }

        foreach ($history->splits as $date => $ratio) {
            $rows[] = ['stock_id' => $stock->id, 'type' => CorporateEventType::Split->value, 'date' => $date, 'amount' => null, 'ratio' => $ratio];
        }

        if ($rows !== []) {
            CorporateEvent::upsert($rows, ['stock_id', 'type', 'date'], ['amount', 'ratio']);
        }
    }

    /**
     * A weekday with no Yahoo bar for anything after the close was not a Trading Day (DATA-9).
     */
    private function recordNonTradingDay(CarbonImmutable $today, int $fetched, int $withTodayBar): void
    {
        $afterClose = now(TradingCalendar::TIMEZONE)->hour >= self::MARK_NON_TRADING_AFTER_HOUR;

        if ($fetched === 0 || $withTodayBar > 0 || ! $afterClose || ! $this->calendar->isTradingDay($today)) {
            return;
        }

        TradingDay::updateOrCreate(['date' => $today->toDateString()], ['is_trading_day' => false, 'reason' => 'No Yahoo bar after the daily sync']);
    }

    /**
     * Keeps the last N Trading Days of Intraday Points (N = intraday_retention_days), counting today.
     */
    private function pruneIntradayPoints(CarbonImmutable $today): void
    {
        $days = $this->calendar->lastTradingDays($today, (int) config('stockdata.intraday_retention_days', 5));

        if (count($days) < (int) config('stockdata.intraday_retention_days', 5)) {
            return;
        }

        $oldest = CarbonImmutable::parse(end($days)->toDateString(), TradingCalendar::TIMEZONE)->setTimezone((string) config('app.timezone'));

        IntradayPoint::where('as_of', '<', $oldest)->delete();
    }
}
