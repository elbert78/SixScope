<?php

namespace App\Services\Alerts;

use App\Enums\AlertStatus;
use App\Enums\AlertType;
use App\Enums\CorporateEventType;
use App\Models\Alert;
use App\Models\CorporateEvent;
use App\Models\NewsItem;
use App\Models\Stock;
use App\Models\StockPrice;
use App\Notifications\AlertTriggered;
use App\Services\MarketData\TradingCalendar;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * Checks armed Alerts (ALT-2, ALT-4) and creates database Notifications (ALT-3).
 *
 * Price above/below and Ex-dividend soon fire once and become `triggered`. Daily move and Volume spike fire
 * at most once per stock per Trading Day (last_triggered_on) and stay armed; they only look at Quotes
 * dated today, so a stale Quote cannot fire them. News alerts fire once per news item and stay armed.
 * Deactivated users get nothing. One failing Alert is reported and does not stop the others.
 */
class AlertEvaluator
{
    /** Minimum daily bars before an average volume computed from stock_prices is trusted. */
    private const MIN_BARS_FOR_AVERAGE = 5;

    /** Bars used for a computed 3-month average volume (about 63 Trading Days). */
    private const AVERAGE_VOLUME_BARS = 63;

    public function __construct(private readonly TradingCalendar $calendar) {}

    /**
     * Runs at the end of each quotes:sync.
     *
     * @return int notifications created
     */
    public function evaluateAfterQuoteSync(): int
    {
        $today = $this->calendar->today();
        $fired = 0;

        $alerts = Alert::query()->armed()->where('type', '!=', AlertType::News->value)
            ->whereHas('user', fn ($query) => $query->whereNull('deactivated_at'))
            ->with(['user', 'stock.quote', 'stock.ratios'])
            ->get();

        foreach ($alerts as $alert) {
            try {
                $observed = $this->observe($alert, $today);

                if ($observed !== null) {
                    $this->fire($alert, $observed, $today->toDateString());
                    $fired++;
                }
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $fired;
    }

    /**
     * Notifies each user with an armed News alert on any of the tagged stocks, once per user and news item.
     *
     * @param  list<int>  $stockIds
     * @return int notifications created
     */
    public function evaluateNewsItem(NewsItem $item, array $stockIds): int
    {
        $alerts = Alert::query()->armed()->where('type', AlertType::News->value)
            ->whereIn('stock_id', $stockIds)
            ->whereHas('user', fn ($query) => $query->whereNull('deactivated_at'))
            ->with(['user', 'stock'])
            ->orderBy('id')
            ->get()
            ->unique('user_id');

        $fired = 0;

        foreach ($alerts as $alert) {
            $alreadyNotified = $alert->user->notifications()
                ->where('type', AlertTriggered::class)
                ->where('data->news_item_id', $item->id)
                ->exists();

            if ($alreadyNotified) {
                continue;
            }

            try {
                $this->fire($alert, null, $this->calendar->today()->toDateString(), $item);
                $fired++;
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $fired;
    }

    /**
     * The observed value when the Alert's condition holds now, else null.
     */
    private function observe(Alert $alert, CarbonImmutable $today): ?float
    {
        $stock = $alert->stock;
        $quote = $stock->quote;
        $threshold = (float) $alert->threshold;

        if ($alert->type->firesOncePerDay() && $alert->last_triggered_on?->toDateString() === $today->toDateString()) {
            return null;
        }

        $quoteIsToday = $quote !== null && $quote->as_of->copy()->setTimezone(TradingCalendar::TIMEZONE)->toDateString() === $today->toDateString();

        return match ($alert->type) {
            AlertType::PriceAbove => $quote !== null && $quote->price >= $threshold ? $quote->price : null,
            AlertType::PriceBelow => $quote !== null && $quote->price <= $threshold ? $quote->price : null,
            AlertType::DailyMove => $quoteIsToday ? $this->dailyMove($quote->price, $quote->previous_close, $threshold) : null,
            AlertType::VolumeSpike => $quoteIsToday && $quote->volume !== null ? $this->volumeMultiple($stock, $quote->volume, $today, $threshold) : null,
            AlertType::ExDividendSoon => $this->daysToExDividend($stock, $today, $threshold),
            AlertType::News => null,
        };
    }

    private function dailyMove(float $price, ?float $previousClose, float $threshold): ?float
    {
        if ($previousClose === null || $previousClose == 0.0) {
            return null;
        }

        $change = ($price - $previousClose) / $previousClose * 100;

        return abs($change) >= $threshold ? $change : null;
    }

    /**
     * Today's volume divided by the 3-month average volume (stock_ratios.avg_volume_3m, else the mean of the last
     * bars before today), when it reaches $threshold.
     */
    private function volumeMultiple(Stock $stock, int $volume, CarbonImmutable $today, float $threshold): ?float
    {
        $average = $stock->ratios?->avg_volume_3m;

        if ($average === null || $average <= 0) {
            $bars = StockPrice::query()->where('stock_id', $stock->id)->whereDate('date', '<', $today->toDateString())
                ->whereNotNull('volume')->orderByDesc('date')->limit(self::AVERAGE_VOLUME_BARS)->pluck('volume');
            $average = $bars->count() >= self::MIN_BARS_FOR_AVERAGE ? $bars->avg() : null;
        }

        if ($average === null || $average <= 0) {
            return null;
        }

        $multiple = $volume / $average;

        return $multiple >= $threshold ? $multiple : null;
    }

    /**
     * Days from today to the next dividend ex-date (today counts as 0), when within $days.
     */
    private function daysToExDividend(Stock $stock, CarbonImmutable $today, float $days): ?float
    {
        $next = CorporateEvent::query()->where('stock_id', $stock->id)
            ->where('type', CorporateEventType::Dividend->value)
            ->whereDate('date', '>=', $today->toDateString())
            ->orderBy('date')->first();

        if ($next === null) {
            return null;
        }

        $away = (int) $today->diffInDays($next->date->copy()->startOfDay(), true);

        return $away <= $days ? (float) $away : null;
    }

    private function fire(Alert $alert, ?float $observed, string $today, ?NewsItem $item = null): void
    {
        $alert->user->notify(new AlertTriggered($alert, $observed, $item));

        $alert->forceFill([
            'last_triggered_at' => now(),
            'last_triggered_on' => $today,
            'status' => $alert->type->firesOnce() ? AlertStatus::Triggered : AlertStatus::Armed,
        ])->save();
    }
}
