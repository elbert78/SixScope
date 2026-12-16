<?php

namespace App\Services\MarketData;

use App\Models\MarketIndex;
use App\Models\Stock;
use App\Support\ChartPalette;
use App\Support\PriceRange;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Builds the data of the Price Chart (CHART-1..4). 1D and 1W come from Yahoo 5-minute bars (PriceHistoryService, cached for a
 * couple of minutes); longer ranges read the stored daily bars after PriceHistoryService has topped them up. A failed Yahoo call
 * leaves whatever is stored or cached: the chart shows it, or the usual empty state when there is nothing.
 *
 * `asOf` is the last intraday point; for daily ranges it is the end of the last Trading Day, so show `from`/`to` (the first and
 * last trading dates of the underlying daily prices, Y-m-d) instead of a time when `daily` is true. `granularity` is
 * 'intraday' (1D, 1W), 'weekly' (5Y candles, dated on each week's first Trading Day) or 'daily'.
 *
 * @phpstan-type ChartData array{availability: array<string, bool>, active: ?string, hasData: bool, change: ?float, asOf: ?CarbonInterface, daily: bool, granularity: string, from: ?string, to: ?string, previousClose: ?float, payload: array<string, mixed>}
 */
class PriceChartService
{
    public const RANGES = ['1D', '1W', '1M', '3M', '6M', '1Y', '5Y'];

    public const SESSION_DEFAULT = '1D';

    public const DEFAULT = '1M';

    /** Trading Days covered by the 1W range. */
    private const WEEK_TRADING_DAYS = 5;

    public function __construct(
        private readonly TradingCalendar $calendar,
        private readonly PriceHistoryService $history,
    ) {}

    public static function isValid(?string $range): bool
    {
        return $range !== null && in_array($range, self::RANGES, true);
    }

    /**
     * 1D while a Session is open, else 1M (CHART-1).
     */
    public function defaultRange(?CarbonInterface $at = null): string
    {
        return $this->calendar->isSessionOpen($at ?? now()) ? self::SESSION_DEFAULT : self::DEFAULT;
    }

    /**
     * @return ChartData
     */
    public function build(Stock|MarketIndex $subject, string $requested): array
    {
        $label = $subject instanceof Stock ? $subject->ticker : $subject->name;

        $points = $this->history->intraday($subject)?->points ?? [];
        $latestDay = $points === [] ? null : $this->jakarta(CarbonImmutable::createFromTimestamp(array_key_last($points)))->startOfDay();
        $dayStart = $latestDay;
        $dayEnd = $latestDay?->addDay();
        $weekStart = $latestDay === null ? null : $this->weekStart($latestDay);

        $hasDay = $latestDay !== null;
        $hasWeek = $hasDay && count($this->window($points, $weekStart, $dayEnd)) >= 2;

        $bounds = $this->bounds($subject);

        if ($bounds->latest === null && $this->history->ensureDaily($subject)) {
            $bounds = $this->bounds($subject);
        }

        $resolve = function () use (&$bounds, $hasDay, $hasWeek, $requested): array {
            $oldest = $bounds->latest === null ? null : CarbonImmutable::parse($bounds->oldest);
            $latest = $bounds->latest === null ? null : CarbonImmutable::parse($bounds->latest);
            $daily = PriceRange::availability($oldest, $latest);
            $availability = ['1D' => $hasDay, '1W' => $hasWeek] + $daily;

            return [$availability, $this->resolve($requested, $availability, $daily), $latest];
        };

        [$availability, $active, $latest] = $resolve();

        if (! in_array($active, ['1D', '1W'], true) && $this->history->ensureDaily($subject)) {
            $bounds = $this->bounds($subject);
            [$availability, $active, $latest] = $resolve();
        }

        $hasDaily = $latest !== null;

        $labels = [];
        $values = [];
        $candles = [];
        $asOf = null;
        $previousClose = null;
        $change = null;
        $from = null;
        $to = null;
        $granularity = in_array($active, ['1D', '1W'], true) ? 'intraday' : ($active === '5Y' ? 'weekly' : 'daily');

        if ($active === '1D' || $active === '1W') {
            $shown = $this->window($points, $active === '1D' ? $dayStart : $weekStart, $dayEnd);

            $labels = array_map(fn (int $timestamp): string => $this->jakarta(CarbonImmutable::createFromTimestamp($timestamp))->format('Y-m-d\TH:i:sP'), array_keys($shown));
            $values = array_values($shown);
            $lastTimestamp = array_key_last($shown);
            $asOf = $lastTimestamp === null ? null : CarbonImmutable::createFromTimestamp($lastTimestamp);

            if ($active === '1D') {
                $previousClose = $this->previousClose($subject, $dayStart, $points);
            }

            $last = $values === [] ? null : end($values);
            $base = $previousClose ?? ($values[0] ?? null);
            $change = $this->change($base, $last, $active === '1D' || count($values) >= 2);
        } elseif ($hasDaily) {
            $query = $subject->prices()->orderBy('date');

            if ($active !== null) {
                $query->where('date', '>=', PriceRange::start($active, $latest)->toDateString());
            }

            $prices = $query->get(['date', 'open', 'high', 'low', 'close']);
            $candles = $this->candles($prices->map(fn ($price) => [
                'date' => $price->date->toDateString(),
                'open' => $price->open === null ? null : (float) $price->open,
                'high' => $price->high === null ? null : (float) $price->high,
                'low' => $price->low === null ? null : (float) $price->low,
                'close' => (float) $price->close,
            ])->all(), $granularity === 'weekly');
            $labels = array_column($candles, 'date');
            $values = array_column($candles, 'close');
            $asOf = $prices->isEmpty() ? null : CarbonImmutable::parse($prices->last()->date->toDateString(), TradingCalendar::TIMEZONE)->endOfDay();
            // Coverage comes from the underlying daily prices: a weekly candle is dated on its first Trading Day.
            $from = $prices->first()?->date->toDateString();
            $to = $prices->last()?->date->toDateString();
            $change = $this->change($prices->first()?->close, $prices->last()?->close, $prices->count() >= 2);
        }

        $datasets = [[
            'label' => $label,
            'color' => ChartPalette::SERIES[0],
            'data' => $values,
        ]];

        if ($previousClose !== null && $labels !== []) {
            $datasets[] = [
                'label' => 'previous_close',
                'color' => ChartPalette::REFERENCE,
                'data' => array_fill(0, count($labels), $previousClose),
                'reference' => true,
            ];
        }

        return [
            'availability' => $availability,
            'active' => $active,
            'hasData' => $labels !== [],
            'change' => $change,
            'asOf' => $asOf,
            'daily' => $candles !== [],
            'granularity' => $granularity,
            'from' => $candles === [] ? null : $from,
            'to' => $candles === [] ? null : $to,
            'previousClose' => $previousClose,
            'payload' => [
                'mode' => 'price',
                'unit' => $subject instanceof Stock ? 'rupiah' : 'points',
                'granularity' => $granularity,
                'type' => $candles === [] ? 'line' : 'candlestick',
                'range' => $active,
                'labels' => $labels,
                'datasets' => $datasets,
                'candles' => $candles,
                'weekOf' => $granularity === 'weekly' ? __('chart.week_of') : null,
            ],
        ];
    }

    /**
     * Daily candles, or weekly ones (open = first open, high = max, low = min, close = last close, dated on the first Trading Day). A null open, high or low falls back to the close.
     *
     * @param  list<array{date: string, open: ?float, high: ?float, low: ?float, close: float}>  $rows  Ordered by date.
     * @return list<array{date: string, open: float, high: float, low: float, close: float}>
     */
    private function candles(array $rows, bool $weekly): array
    {
        $candles = [];
        $weeks = [];

        foreach ($rows as $row) {
            $open = $row['open'] ?? $row['close'];
            $high = $row['high'] ?? $row['close'];
            $low = $row['low'] ?? $row['close'];
            $candle = [
                'date' => $row['date'],
                'open' => $open,
                'high' => max($high, $open, $row['close']),
                'low' => min($low, $open, $row['close']),
                'close' => $row['close'],
            ];

            if (! $weekly) {
                $candles[] = $candle;

                continue;
            }

            $week = CarbonImmutable::parse($row['date'])->startOfWeek()->toDateString();

            if (! isset($weeks[$week])) {
                $weeks[$week] = $candle;

                continue;
            }

            $weeks[$week]['high'] = max($weeks[$week]['high'], $candle['high']);
            $weeks[$week]['low'] = min($weeks[$week]['low'], $candle['low']);
            $weeks[$week]['close'] = $candle['close'];
        }

        return $weekly ? array_values($weeks) : $candles;
    }

    /**
     * The requested range if it has data, else the closest sensible one; null means "all daily data".
     *
     * @param  array<string, bool>  $availability
     * @param  array<string, bool>  $daily
     */
    private function resolve(string $requested, array $availability, array $daily): ?string
    {
        if (! self::isValid($requested)) {
            $requested = self::DEFAULT;
        }

        if ($availability[$requested] ?? false) {
            return $requested;
        }

        $fallback = PriceRange::resolve(array_key_exists($requested, $daily) ? $requested : self::DEFAULT, $daily);

        if ($fallback !== null) {
            return $fallback;
        }

        return match (true) {
            $availability['1D'] => '1D',
            default => null,
        };
    }

    /**
     * The first day of the 1W window: the 5th Trading Day up to and including $latestDay.
     */
    private function weekStart(CarbonImmutable $latestDay): CarbonImmutable
    {
        $days = $this->calendar->lastTradingDays($latestDay, self::WEEK_TRADING_DAYS);
        $first = $days === [] ? $latestDay : min($latestDay, end($days));

        return CarbonImmutable::parse($first->format('Y-m-d'), TradingCalendar::TIMEZONE);
    }

    /**
     * The intraday prices from $from (inclusive) to $until (exclusive).
     *
     * @param  array<int, float>  $points  unix timestamp => price
     * @return array<int, float>
     */
    private function window(array $points, CarbonImmutable $from, CarbonImmutable $until): array
    {
        return array_filter($points, fn (float $price, int $timestamp): bool => $timestamp >= $from->getTimestamp() && $timestamp < $until->getTimestamp(), ARRAY_FILTER_USE_BOTH);
    }

    /**
     * @return object{oldest: ?string, latest: ?string}
     */
    private function bounds(Stock|MarketIndex $subject): object
    {
        return $subject->prices()->selectRaw('MIN(date) as oldest, MAX(date) as latest')->first();
    }

    /**
     * The close before the shown day: the stored Quote value when the day is the Quote's own day, else the previous daily close,
     * else the last intraday price before the day.
     *
     * @param  array<int, float>  $points  unix timestamp => price
     */
    private function previousClose(Stock|MarketIndex $subject, CarbonImmutable $day, array $points): ?float
    {
        $quoteDay = $subject->as_of === null ? null : $this->jakarta($subject->as_of)->startOfDay();

        if ($quoteDay !== null && $quoteDay->equalTo($day) && $subject->previous_close !== null) {
            return (float) $subject->previous_close;
        }

        $close = $subject->prices()->where('date', '<', $day->toDateString())->orderByDesc('date')->value('close');

        if ($close !== null) {
            return (float) $close;
        }

        $before = array_filter($points, fn (float $price, int $timestamp): bool => $timestamp < $day->getTimestamp(), ARRAY_FILTER_USE_BOTH);

        return $before === [] ? null : (float) end($before);
    }

    private function change(?float $from, ?float $to, bool $enough): ?float
    {
        if (! $enough || $from === null || $to === null || (float) $from === 0.0) {
            return null;
        }

        return ($to - $from) / $from * 100;
    }

    private function jakarta(CarbonInterface|string $value): CarbonImmutable
    {
        $moment = $value instanceof CarbonInterface
            ? CarbonImmutable::instance($value)
            : CarbonImmutable::parse($value, config('app.timezone'));

        return $moment->setTimezone(TradingCalendar::TIMEZONE);
    }
}
