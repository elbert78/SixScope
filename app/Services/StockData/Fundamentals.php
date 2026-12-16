<?php

namespace App\Services\StockData;

/**
 * Everything the on-request fundamentals fetch takes from a provider for one stock. A null value is Missing.
 *
 * `ratios` is keyed by stock_ratios column. Percentage Ratios are percent values (21.0), DER is a plain ratio.
 * `statements` entries use the financial_statements vocabulary (statement income|balance|cashflow, period quarterly|annual).
 */
final readonly class Fundamentals
{
    /**
     * @param  array<string, float|string|null>  $ratios  `last_ex_dividend_date` is a Y-m-d string, the rest are numbers
     * @param  array{insiders_pct: ?float, institutions_pct: ?float, institutions_float_pct: ?float, institutions_count: ?int}  $ownership
     * @param  list<array{statement: string, period: string, period_end: string, line_item: string, value: float}>  $statements
     */
    public function __construct(
        public string $symbol,
        public ?string $sector,
        public ?string $industry,
        public ?string $description,
        public array $ratios,
        public array $ownership,
        public array $statements,
        public ?string $nextEarningsDate,
        public ?string $nextExDividendDate,
    ) {}
}
