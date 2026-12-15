<?php

namespace App\Services\StockData;

interface FundamentalsProvider
{
    /**
     * Ratios, statements, ownership and upcoming event dates of one stock (an IDX code without ".JK").
     * Returns null when the provider does not know the stock or has no data for it.
     *
     * @throws StockDataUnavailableException
     */
    public function fundamentals(string $symbol): ?Fundamentals;
}
