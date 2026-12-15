<?php

namespace App\Services\StockData;

interface UniverseSource
{
    /**
     * Every issuer in the universe list.
     *
     * @return list<UniverseEntry>
     *
     * @throws StockDataUnavailableException
     */
    public function issuers(): array;
}
