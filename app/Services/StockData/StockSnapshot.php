<?php

namespace App\Services\StockData;

use Carbon\CarbonImmutable;

/**
 * Latest quote and Indicators for one Stock. A null Indicator means Missing.
 * Dividend yield is 0 (not null) when the stock pays no dividend.
 */
final readonly class StockSnapshot
{
    public function __construct(
        public string $ticker,
        public ?string $name,
        public ?string $sector,
        public ?string $description,
        public ?float $price,
        public ?float $previousClose,
        public ?float $marketCap,
        public ?float $peRatio,
        public ?float $dividendYield,
        public ?float $revenueGrowth,
        public ?CarbonImmutable $dataDate,
    ) {}
}
