<?php

namespace App\Services\StockData;

/**
 * Daily bars (oldest first) with the dividend and split events of the same range.
 */
final readonly class PriceHistory
{
    /**
     * @param  list<DailyBar>  $bars
     * @param  array<string, float>  $dividends  ex-date (Y-m-d) => amount per share
     * @param  array<string, string>  $splits  date (Y-m-d) => ratio such as "2:1"
     */
    public function __construct(
        public array $bars,
        public array $dividends = [],
        public array $splits = [],
    ) {}
}
