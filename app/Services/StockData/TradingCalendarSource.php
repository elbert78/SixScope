<?php

namespace App\Services\StockData;

interface TradingCalendarSource
{
    /**
     * IDX trading holidays (weekday closures).
     *
     * @return list<Holiday>
     *
     * @throws StockDataUnavailableException
     */
    public function holidays(): array;
}
