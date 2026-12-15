<?php

namespace App\Services\StockData;

interface QuoteProvider
{
    /**
     * Batched Quotes. Stocks are IDX codes without ".JK" and indices keep their "^" prefix.
     * Symbols the provider does not know are missing from the result.
     *
     * @param  list<string>  $symbols
     * @return array<string, Quote> keyed by the requested symbol
     *
     * @throws StockDataUnavailableException
     */
    public function quotes(array $symbols): array;
}
