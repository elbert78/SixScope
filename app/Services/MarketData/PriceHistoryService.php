<?php

namespace App\Services\MarketData;

use App\Enums\CorporateEventType;
use App\Models\CorporateEvent;
use App\Models\IndexPrice;
use App\Models\MarketIndex;
use App\Models\Stock;
use App\Models\StockPrice;
use App\Services\Portfolio\ExpectedDividendService;
use App\Services\StockData\IntradaySeries;
use App\Services\StockData\PriceHistory;
use App\Services\StockData\PriceHistoryProvider;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Yahoo price history on request, with no scheduler. ensureDaily() fetches the daily bars (and dividend and split
 * events) a stock or index is missing up to the latest completed Trading Day and writes them into stock_prices or
 * index_prices, which act as the cache; intraday() returns 5-minute bars cached for a couple of minutes.
 * A failed fetch is logged and remembered for a while: the stored data is kept and nothing is thrown.
 */
class PriceHistoryService
{
    /** WIB hour from which today's daily bar is complete (the session ends 15:50). */
    private const CLOSE_HOUR = 16;

    /** Seconds the last intraday series is kept as a fallback for when Yahoo fails. */
    private const INTRADAY_STALE_SECONDS = 604800;

    /** Seconds a failed intraday fetch is not retried. */
    private const INTRADAY_FAILURE_SECONDS = 60;

    public function __construct(
        private readonly PriceHistoryProvider $provider,
        private readonly TradingCalendar $calendar,
    ) {}

    /**
     * The latest Trading Day whose daily bar is final: today after the close, else the Trading Day before today.
     */
    public function latestCompletedDay(): CarbonImmutable
    {
        $today = $this->calendar->today();

        if ($this->calendar->isTradingDay($today) && now(TradingCalendar::TIMEZONE)->hour >= self::CLOSE_HOUR) {
            return $today;
        }

        return $this->calendar->previousTradingDay($today);
    }

    /**
     * Fetches the missing daily bars of one stock or index when its stored bars stop before the latest completed Trading Day.
     *
     * @return bool whether Yahoo was called
     */
    public function ensureDaily(Stock|MarketIndex $subject): bool
    {
        if (! config('stockdata.live_refresh')) {
            return false;
        }

        $marker = 'price-history:checked:'.class_basename($subject).':'.$subject->getKey();

        if (Cache::has($marker)) {
            return false;
        }

        $expected = $this->latestCompletedDay();
        $latest = $subject->prices()->max('date');
        $latest = $latest === null ? null : substr((string) $latest, 0, 10);

        if ($latest !== null && $latest >= $expected->toDateString()) {
            Cache::put($marker, true, (int) config('stockdata.history.check_seconds', 600));

            return false;
        }

        try {
            $history = $this->provider->daily($this->symbol($subject), $this->rangeFor($latest, $this->calendar->today()));

            if ($history === null) {
                throw new \RuntimeException('Yahoo has no data for this symbol.');
            }

            $this->store($subject, $history, $expected->toDateString());
        } catch (Throwable $e) {
            Log::warning("Price history fetch failed for {$this->symbol($subject)}: ".$e->getMessage());
            Cache::put($marker, true, (int) config('stockdata.history.failure_seconds', 900));

            return true;
        }

        Cache::put($marker, true, (int) config('stockdata.history.check_seconds', 600));

        return true;
    }

    /**
     * ensureDaily() for each subject, stopping after the configured number of Yahoo calls so a long list stays bounded.
     *
     * @param  iterable<Stock|MarketIndex>  $subjects
     */
    public function ensureMany(iterable $subjects): void
    {
        $budget = (int) config('stockdata.history.max_fetches_per_request', 10);

        foreach ($subjects as $subject) {
            if ($budget <= 0) {
                return;
            }

            if ($this->ensureDaily($subject)) {
                $budget--;
            }
        }
    }

    /**
     * The 5-minute prices of the last five trading sessions, cached for intraday_cache_seconds. When Yahoo fails the
     * last series fetched is returned (null when there never was one).
     */
    public function intraday(Stock|MarketIndex $subject): ?IntradaySeries
    {
        $base = 'price-history:intraday:'.class_basename($subject).':'.$subject->getKey();

        $fresh = Cache::get("{$base}:fresh");

        if (is_array($fresh)) {
            return new IntradaySeries($fresh);
        }

        $stale = Cache::get("{$base}:stale");
        $fallback = is_array($stale) ? new IntradaySeries($stale) : null;

        if (! config('stockdata.live_refresh') || Cache::has("{$base}:failed")) {
            return $fallback;
        }

        try {
            $series = $this->provider->intraday($this->symbol($subject), '5d') ?? new IntradaySeries([]);
        } catch (Throwable $e) {
            Log::warning("Intraday fetch failed for {$this->symbol($subject)}: ".$e->getMessage());
            Cache::put("{$base}:failed", true, self::INTRADAY_FAILURE_SECONDS);

            return $fallback;
        }

        Cache::put("{$base}:fresh", $series->points, (int) config('stockdata.intraday_cache_seconds', 120));
        Cache::put("{$base}:stale", $series->points, self::INTRADAY_STALE_SECONDS);

        return $series;
    }

    private function symbol(Stock|MarketIndex $subject): string
    {
        return $subject instanceof Stock ? $subject->ticker : $subject->symbol;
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

    /**
     * @param  string  $through  bars after this date (today's unfinished bar) are not stored
     */
    private function store(Stock|MarketIndex $subject, PriceHistory $history, string $through): void
    {
        $isStock = $subject instanceof Stock;
        $owner = $isStock ? 'stock_id' : 'market_index_id';

        $rows = [];

        foreach ($history->bars as $bar) {
            if ($bar->date > $through) {
                continue;
            }

            $rows[] = [
                $owner => $subject->getKey(),
                'date' => $bar->date,
                'open' => $bar->open,
                'high' => $bar->high,
                'low' => $bar->low,
                'close' => $bar->close,
                'volume' => $bar->volume,
            ];
        }

        DB::transaction(function () use ($subject, $history, $rows, $isStock, $owner): void {
            foreach (array_chunk($rows, 200) as $chunk) {
                $isStock
                    ? StockPrice::upsert($chunk, [$owner, 'date'], ['open', 'high', 'low', 'close', 'volume'])
                    : IndexPrice::upsert($chunk, [$owner, 'date'], ['open', 'high', 'low', 'close', 'volume']);
            }

            if ($isStock) {
                $this->storeEvents($subject, $history);
            }
        });

        if ($isStock && $history->dividends !== []) {
            app(ExpectedDividendService::class)->syncStock($subject->id);
        }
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
}
