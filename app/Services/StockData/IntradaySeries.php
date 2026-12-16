<?php

namespace App\Services\StockData;

/**
 * Intraday prices (oldest first) of a stock or an index, as unix timestamp => price.
 */
final readonly class IntradaySeries
{
    /**
     * @param  array<int, float>  $points  unix timestamp (seconds) => price
     */
    public function __construct(public array $points) {}
}
