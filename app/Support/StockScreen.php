<?php

namespace App\Support;

use App\Models\Stock;
use Illuminate\Database\Eloquent\Builder;

/**
 * Shared Screen query used by the Screener and the Overview movers. Inactive stocks are never part of a Screen.
 * Ratios come from `stock_ratios` (left-joined only when a Filter or sort needs one); Market Cap, price and the
 * profile fields come from `stocks`. A Missing (null) value never passes an active Filter on it (SCR-5).
 */
class StockScreen
{
    public const TRILLION = 1_000_000_000_000;

    /** Sort columns that live on `stocks`. */
    public const STOCK_COLUMNS = ['ticker', 'name', 'sector', 'industry', 'price', 'price_change_percent'];

    /** Sort keys of the first Screener, kept so old saved screens and URLs still load. */
    public const LEGACY_KEYS = ['pe_ratio' => 'pe', 'pb_ratio' => 'pbv'];

    private const PRICE_CHANGE = '(stocks.price - stocks.previous_close) * 100.0 / NULLIF(stocks.previous_close, 0)';

    /**
     * Every sort column: stock columns, every screenable Ratio and the last ex-dividend date.
     *
     * @return list<string>
     */
    public static function sortable(): array
    {
        return [...self::STOCK_COLUMNS, ...RatioCatalog::screenable(), 'last_ex_dividend_date'];
    }

    /**
     * The key an old saved filter or sort name now has (`pe_ratio_min` => `pe_min`, `pe_ratio` => `pe`).
     */
    public static function modernKey(string $key): string
    {
        foreach (self::LEGACY_KEYS as $old => $new) {
            if ($key === $old) {
                return $new;
            }

            if (str_starts_with($key, $old.'_')) {
                return $new.substr($key, strlen($old));
            }
        }

        return $key;
    }

    /**
     * @param  array<string, mixed>  $filters  `<ratio>_min` / `<ratio>_max` for any screenable Ratio, plus `sector`, `industry` and `lq45`
     * @return Builder<Stock>
     */
    public static function query(
        array $filters = [],
        ?string $search = null,
        ?string $sortBy = null,
        string $direction = 'asc',
    ): Builder {
        $query = Stock::query()->active()->search($search)->select('stocks.*');

        foreach (['sector', 'industry'] as $field) {
            if (is_string($filters[$field] ?? null) && $filters[$field] !== '') {
                $query->where("stocks.{$field}", $filters[$field]);
            }
        }

        if (in_array($filters['lq45'] ?? null, [true, 1, '1'], true)) {
            $query->where('stocks.is_lq45', true);
        }

        foreach (RatioCatalog::screenable() as $key) {
            $min = self::bound($filters["{$key}_min"] ?? null);
            $max = self::bound($filters["{$key}_max"] ?? null);

            if ($min === null && $max === null) {
                continue;
            }

            $column = self::column($key);
            $scale = RatioCatalog::DEFINITIONS[$key]['scale'] ?? 1;

            if (self::column($key) !== "stocks.{$key}") {
                self::joinRatios($query);
            }

            $query->whereNotNull($column);

            if ($min !== null) {
                $query->where($column, '>=', $min * $scale);
            }

            if ($max !== null) {
                $query->where($column, '<=', $max * $scale);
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
        $sortBy = $sortBy === null ? null : self::modernKey($sortBy);

        if ($sortBy === null || ! in_array($sortBy, self::sortable(), true)) {
            return $query->orderBy('stocks.ticker');
        }

        $expression = $sortBy === 'price_change_percent' ? self::PRICE_CHANGE : self::column($sortBy);

        if (str_starts_with($expression, 'stock_ratios.')) {
            self::joinRatios($query);
        }

        // NULLs always last, in both directions.
        return $query
            ->orderByRaw("({$expression}) IS NULL")
            ->orderByRaw("{$expression} {$direction}")
            ->orderBy('stocks.ticker');
    }

    /**
     * The qualified column a sort or Filter key reads.
     */
    public static function column(string $key): string
    {
        if (in_array($key, ['market_cap', ...self::STOCK_COLUMNS], true)) {
            return "stocks.{$key}";
        }

        return "stock_ratios.{$key}";
    }

    /**
     * @param  Builder<Stock>  $query
     */
    private static function joinRatios(Builder $query): void
    {
        foreach ($query->getQuery()->joins ?? [] as $join) {
            if ($join->table === 'stock_ratios') {
                return;
            }
        }

        $query->leftJoin('stock_ratios', 'stock_ratios.stock_id', '=', 'stocks.id');
    }

    private static function bound(mixed $value): ?float
    {
        return $value === null || $value === '' || ! is_numeric($value) ? null : (float) $value;
    }
}
