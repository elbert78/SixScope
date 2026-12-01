<?php

namespace App\Services\StockData;

use Carbon\CarbonInterface;

interface StockDataProvider
{
    /**
     * @param  string  $ticker  IDX code without ".JK"
     *
     * @throws StockDataUnavailableException
     */
    public function quote(string $ticker): StockSnapshot;

    /**
     * Daily closes on or after $from (oldest first).
     *
     * @return array<string, float> date (Y-m-d) => close
     *
     * @throws StockDataUnavailableException
     */
    public function history(string $ticker, CarbonInterface $from): array;

    /**
     * Returns null when the provider does not have this index (e.g. LQ45 on some sources).
     *
     * @throws StockDataUnavailableException
     */
    public function index(string $symbol): ?IndexSnapshot;
}
