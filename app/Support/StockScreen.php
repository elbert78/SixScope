<?php

namespace App\Support;

use App\Models\Stock;
use Illuminate\Database\Eloquent\Builder;

/**
 * Shared Screen query used by the Screener and the Overview movers. Inactive stocks are never part of a Screen.
 */
class StockScreen
{
    public const SORTABLE = [
        'ticker', 'name', 'price', 'market_cap', 'pe_ratio',
        'dividend_yield', 'revenue_growth', 'price_change_percent',
    ];

    public const TRILLION = 1_000_000_000_000;

    /**
     * Filter key => [column, multiplier applied to the bound].
     * Market Cap bounds are entered in trillions of rupiah.
     */
    private const FILTERS = [
        'market_cap' => ['market_cap', self::TRILLION],
        'pe' => ['pe_ratio', 1],
        'dividend_yield' => ['dividend_yield', 1],
        'revenue_growth' => ['revenue_growth', 1],
    ];

    /**
     * @param  array<string, mixed>  $filters  keys: market_cap_min|max, pe_min|max, dividend_yield_min|max, revenue_growth_min|max
     * @return Builder<Stock>
     */
    public static function query(
        array $filters = [],
        ?string $search = null,
        ?string $sortBy = null,
        string $direction = 'asc',
    ): Builder {
        $query = Stock::query()->active()->search($search);

        foreach (self::FILTERS as $key => [$column, $multiplier]) {
            $min = self::bound($filters["{$key}_min"] ?? null);
            $max = self::bound($filters["{$key}_max"] ?? null);

            if ($min !== null) {
                $query->whereNotNull($column)->where($column, '>=', $min * $multiplier);
            }

            if ($max !== null) {
                $query->whereNotNull($column)->where($column, '<=', $max * $multiplier);
            }
        }

        return self::applySort($query, $sortBy, $direction);
    }

    /**
     * @param  Builder<Stock>  $query
     * @return Builder<Stock>
     */
    public static function applySort(Builder $query, ?string $sortBy, string $direction = 'asc'): Builder
    {
        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

        if ($sortBy === null || ! in_array($sortBy, self::SORTABLE, true)) {
            return $query->orderBy('ticker');
        }

        if ($sortBy === 'price_change_percent') {
            $expression = '(price - previous_close) * 100.0 / NULLIF(previous_close, 0)';
        } else {
            $expression = $sortBy;
        }

        // NULLs always last, in both directions.
        return $query
            ->orderByRaw("({$expression}) IS NULL")
            ->orderByRaw("{$expression} {$direction}")
            ->orderBy('ticker');
    }

    private static function bound(mixed $value): ?float
    {
        return $value === null || $value === '' || ! is_numeric($value) ? null : (float) $value;
    }
}
