<?php

namespace App\Support;

use App\Models\Stock;
use Carbon\CarbonInterface;

/**
 * The Ratios of STK-3: their group, display format, "best" direction for Compare (CMP-2) and Screener filter unit.
 * One place so the Stock page, Screener and Compare agree. Labels live in `lang/*\/ratios.php`.
 */
class RatioCatalog
{
    public const GROUPS = ['valuation', 'per_share', 'profitability', 'growth', 'health', 'dividend', 'trading'];

    /**
     * key => group, source (where the value lives), format, best (`min` or `max`; null when none is defined),
     * bank_na (does not apply to banks, STK-4), unit (Screener filter unit; bounds are entered in it) and scale
     * (stored value per filter unit).
     *
     * @var array<string, array{group: string, source: string, format: string, best: string|null, bank_na?: bool, unit?: string, scale?: float}>
     */
    public const DEFINITIONS = [
        'pe' => ['group' => 'valuation', 'source' => 'ratio', 'format' => 'multiple', 'best' => 'min'],
        'pbv' => ['group' => 'valuation', 'source' => 'ratio', 'format' => 'multiple', 'best' => 'min'],
        'ps' => ['group' => 'valuation', 'source' => 'ratio', 'format' => 'multiple', 'best' => 'min'],
        'ev_ebitda' => ['group' => 'valuation', 'source' => 'ratio', 'format' => 'multiple', 'best' => 'min', 'bank_na' => true],
        'earnings_yield' => ['group' => 'valuation', 'source' => 'ratio', 'format' => 'percent', 'best' => 'max', 'unit' => 'percent'],

        'eps' => ['group' => 'per_share', 'source' => 'ratio', 'format' => 'rupiah', 'best' => 'max', 'unit' => 'rupiah'],
        'bvps' => ['group' => 'per_share', 'source' => 'ratio', 'format' => 'rupiah', 'best' => 'max', 'unit' => 'rupiah'],
        'dps' => ['group' => 'per_share', 'source' => 'ratio', 'format' => 'rupiah', 'best' => 'max', 'unit' => 'rupiah'],

        'roe' => ['group' => 'profitability', 'source' => 'ratio', 'format' => 'percent', 'best' => 'max', 'unit' => 'percent'],
        'roa' => ['group' => 'profitability', 'source' => 'ratio', 'format' => 'percent', 'best' => 'max', 'unit' => 'percent'],
        'gross_margin' => ['group' => 'profitability', 'source' => 'ratio', 'format' => 'percent', 'best' => 'max', 'unit' => 'percent'],
        'operating_margin' => ['group' => 'profitability', 'source' => 'ratio', 'format' => 'percent', 'best' => 'max', 'unit' => 'percent'],
        'net_margin' => ['group' => 'profitability', 'source' => 'ratio', 'format' => 'percent', 'best' => 'max', 'unit' => 'percent'],

        'revenue_growth' => ['group' => 'growth', 'source' => 'ratio', 'format' => 'growth', 'best' => 'max', 'unit' => 'percent'],
        'earnings_growth' => ['group' => 'growth', 'source' => 'ratio', 'format' => 'growth', 'best' => 'max', 'unit' => 'percent'],
        'net_income_cagr_3y' => ['group' => 'growth', 'source' => 'ratio', 'format' => 'growth', 'best' => 'max', 'unit' => 'percent'],

        'der' => ['group' => 'health', 'source' => 'ratio', 'format' => 'multiple', 'best' => 'min', 'bank_na' => true],
        'current_ratio' => ['group' => 'health', 'source' => 'ratio', 'format' => 'multiple', 'best' => 'max', 'bank_na' => true],
        'total_debt' => ['group' => 'health', 'source' => 'ratio', 'format' => 'abbreviated', 'best' => 'max', 'unit' => 'trillion', 'scale' => 1e12],
        'total_cash' => ['group' => 'health', 'source' => 'ratio', 'format' => 'abbreviated', 'best' => 'max', 'unit' => 'trillion', 'scale' => 1e12],

        'dividend_yield' => ['group' => 'dividend', 'source' => 'ratio', 'format' => 'percent', 'best' => 'max', 'unit' => 'percent'],
        'payout_ratio' => ['group' => 'dividend', 'source' => 'ratio', 'format' => 'percent', 'best' => 'max', 'unit' => 'percent'],
        'last_ex_dividend_date' => ['group' => 'dividend', 'source' => 'ratio', 'format' => 'date', 'best' => null],

        'open' => ['group' => 'trading', 'source' => 'quote', 'format' => 'rupiah', 'best' => null],
        'high' => ['group' => 'trading', 'source' => 'quote', 'format' => 'rupiah', 'best' => null],
        'low' => ['group' => 'trading', 'source' => 'quote', 'format' => 'rupiah', 'best' => null],
        'volume' => ['group' => 'trading', 'source' => 'quote', 'format' => 'number', 'best' => null],
        'value' => ['group' => 'trading', 'source' => 'quote', 'format' => 'abbreviated', 'best' => null],
        'week52_high' => ['group' => 'trading', 'source' => 'ratio', 'format' => 'rupiah', 'best' => 'max', 'unit' => 'rupiah'],
        'week52_low' => ['group' => 'trading', 'source' => 'ratio', 'format' => 'rupiah', 'best' => 'max', 'unit' => 'rupiah'],
        'avg_volume_3m' => ['group' => 'trading', 'source' => 'ratio', 'format' => 'number', 'best' => 'max', 'unit' => 'shares'],
        'beta' => ['group' => 'trading', 'source' => 'ratio', 'format' => 'decimal', 'best' => 'max'],
        'market_cap' => ['group' => 'trading', 'source' => 'stock', 'format' => 'abbreviated', 'best' => 'max', 'unit' => 'trillion', 'scale' => 1e12],
        'shares_outstanding' => ['group' => 'trading', 'source' => 'ratio', 'format' => 'compact', 'best' => 'max', 'unit' => 'million', 'scale' => 1e6],
        'float_shares' => ['group' => 'trading', 'source' => 'ratio', 'format' => 'compact', 'best' => 'max', 'unit' => 'million', 'scale' => 1e6],
    ];

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::DEFINITIONS);
    }

    /**
     * Keys of a group, in STK-3 order.
     *
     * @return list<string>
     */
    public static function inGroup(string $group): array
    {
        return array_keys(array_filter(self::DEFINITIONS, fn (array $definition): bool => $definition['group'] === $group));
    }

    /**
     * Numeric Ratios the Screener can filter and sort on (those stored in `stock_ratios`, plus Market Cap on `stocks`).
     *
     * @return list<string>
     */
    public static function screenable(): array
    {
        return array_keys(array_filter(
            self::DEFINITIONS,
            fn (array $definition, string $key): bool => $key !== 'last_ex_dividend_date' && in_array($definition['source'], ['ratio', 'stock'], true),
            ARRAY_FILTER_USE_BOTH,
        ));
    }

    public static function label(string $key): string
    {
        return __('ratios.labels.'.$key);
    }

    public static function appliesTo(Stock $stock, string $key): bool
    {
        return ! (self::DEFINITIONS[$key]['bank_na'] ?? false) || ! $stock->isBank();
    }

    /**
     * The raw value of a Ratio for a stock; null is Missing. Reads the loaded `ratios` and `quote` relations.
     */
    public static function value(Stock $stock, string $key): float|CarbonInterface|null
    {
        return match (self::DEFINITIONS[$key]['source']) {
            'quote' => $stock->quote?->{$key},
            'stock' => $stock->{$key} ?? $stock->ratios?->{$key},
            default => $stock->ratios?->{$key},
        };
    }

    /**
     * The display string of a value: "N/A" when Missing.
     */
    public static function format(string $key, float|CarbonInterface|null $value): string
    {
        if ($value === null) {
            return Format::NA;
        }

        if ($value instanceof CarbonInterface) {
            return Format::date($value);
        }

        return match (self::DEFINITIONS[$key]['format']) {
            'multiple' => Format::multiple($value),
            'percent' => Format::percent($value),
            'growth' => Format::percent($value, true),
            'rupiah' => Format::rupiah($value),
            'abbreviated' => Format::marketCap($value),
            'compact' => Format::compact($value),
            'number' => Format::number($value),
            'decimal' => Format::ratio($value),
            default => (string) $value,
        };
    }

    /**
     * Ticker(s) holding the best value of a Ratio among the stocks (CMP-2). Missing values are ignored, "lowest is best"
     * ignores non-positive values (a loss makes a multiple meaningless), and a row with fewer than two values or only ties has no best.
     *
     * @param  iterable<Stock>  $stocks  with `ratios` and `quote` loaded
     * @return list<string>
     */
    public static function best(iterable $stocks, string $key): array
    {
        $direction = self::DEFINITIONS[$key]['best'] ?? null;

        if ($direction === null) {
            return [];
        }

        $values = [];

        foreach ($stocks as $stock) {
            $value = self::value($stock, $key);

            if ($value === null || ! self::appliesTo($stock, $key) || ($direction === 'min' && $value <= 0)) {
                continue;
            }

            $values[$stock->ticker] = (float) $value;
        }

        if (count($values) < 2 || count(array_unique($values)) === 1) {
            return [];
        }

        $best = $direction === 'max' ? max($values) : min($values);

        return array_keys(array_filter($values, fn (float $value): bool => $value === $best));
    }
}
