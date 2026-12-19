<?php

namespace App\Services\StockData;

interface PriceHistoryProvider
{
    /**
     * Daily OHLCV bars and dividend and split events for a stock ticker or an index symbol.
     * Returns null when the provider has no data for the symbol.
     *
     * @param  string  $range  a provider range such as "5d", "1mo", "1y" or "5y"
     *
     * @throws StockDataUnavailableException
     */
    public function daily(string $symbol, string $range): ?PriceHistory;

    /**
     * Intraday prices (5-minute bars, about 10 minutes delayed) of a stock ticker or an index symbol.
     * Returns null when the provider has no data for the symbol.
     *
     * @param  string  $range  a provider range such as "1d" or "5d"
     *
     * @throws StockDataUnavailableException
     */
    public function intraday(string $symbol, string $range): ?IntradaySeries;
}
