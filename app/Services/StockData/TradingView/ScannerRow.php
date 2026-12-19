<?php

namespace App\Services\StockData\TradingView;

use Carbon\CarbonImmutable;

/**
 * One row of the TradingView scanner: a stock or an index, with every field the scanner may leave null.
 * Percentages are percent values (21.0 = 21%); debtToEquity is a plain ratio; the four event dates are WIB dates (Y-m-d).
 */
final readonly class ScannerRow
{
    /**
     * @param  list<string>  $columns
     * @param  list<mixed>  $values
     */
    public static function make(string $symbol, array $columns, array $values): self
    {
        $data = array_combine($columns, array_pad($values, count($columns), null));
        $number = fn (string $column): ?float => is_numeric($data[$column] ?? null) ? (float) $data[$column] : null;
        $text = fn (string $column): ?string => is_string($data[$column] ?? null) && trim($data[$column]) !== '' ? trim($data[$column]) : null;

        $date = fn (string $column): ?string => is_numeric($data[$column] ?? null)
            ? CarbonImmutable::createFromTimestampUTC((int) $data[$column])->setTimezone('Asia/Jakarta')->toDateString()
            : null;

        $price = $number('close');
        $change = $number('change_abs');

        return new self(
            ticker: strtoupper(str_contains($symbol, ':') ? substr(strrchr($symbol, ':'), 1) : $symbol),
            name: $text('description'),
            price: $price,
            previousClose: $price !== null && $change !== null ? round($price - $change, 4) : null,
            open: $number('open'),
            high: $number('high'),
            low: $number('low'),
            volume: $number('volume'),
            value: $number('Value.Traded'),
            marketCap: $number('market_cap_basic'),
            sector: $text('sector'),
            industry: $text('industry'),
            sessionStart: is_numeric($data['time'] ?? null) ? CarbonImmutable::createFromTimestampUTC((int) $data['time']) : null,
            ratios: [
                'pe' => $number('price_earnings_ttm'),
                'pbv' => $number('price_book_fq'),
                'ps' => $number('price_sales_current'),
                'ev_ebitda' => $number('enterprise_value_ebitda_ttm'),
                'eps' => $number('earnings_per_share_basic_ttm'),
                'bvps' => $number('book_value_per_share_fq'),
                'dps' => $number('dps_common_stock_prim_issue_fy'),
                'roe' => $number('return_on_equity'),
                'roa' => $number('return_on_assets'),
                'gross_margin' => $number('gross_margin'),
                'operating_margin' => $number('operating_margin'),
                'net_margin' => $number('net_margin'),
                'revenue_growth' => $number('total_revenue_yoy_growth_ttm'),
                'earnings_growth' => $number('net_income_yoy_growth_ttm'),
                'der' => $number('debt_to_equity'),
                'current_ratio' => $number('current_ratio'),
                'total_debt' => $number('total_debt'),
                'total_cash' => $number('cash_n_short_term_invest_fq'),
                'dividend_yield' => $number('dividends_yield_current'),
                'payout_ratio' => $number('dividend_payout_ratio_ttm'),
                'week52_high' => $number('price_52_week_high'),
                'week52_low' => $number('price_52_week_low'),
                'avg_volume_3m' => $number('average_volume_90d_calc'),
                'beta' => $number('beta_1_year'),
                'shares_outstanding' => $number('total_shares_outstanding'),
                'float_shares' => $number('float_shares_outstanding'),
            ],
            nextEarningsDate: $date('earnings_release_next_date'),
            nextExDividendDate: $date('dividend_ex_date_upcoming'),
            nextDividendAmount: $number('dividend_amount_upcoming'),
            lastExDividendDate: $date('dividend_ex_date_recent'),
        );
    }

    /**
     * @param  array<string, float|null>  $ratios  keyed by stock_ratios column
     */
    public function __construct(
        public string $ticker,
        public ?string $name,
        public ?float $price,
        public ?float $previousClose,
        public ?float $open,
        public ?float $high,
        public ?float $low,
        public ?float $volume,
        public ?float $value,
        public ?float $marketCap,
        public ?string $sector,
        public ?string $industry,
        public ?CarbonImmutable $sessionStart,
        public array $ratios,
        public ?string $nextEarningsDate = null,
        public ?string $nextExDividendDate = null,
        public ?float $nextDividendAmount = null,
        public ?string $lastExDividendDate = null,
    ) {}
}
