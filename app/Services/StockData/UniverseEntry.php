<?php

namespace App\Services\StockData;

final readonly class UniverseEntry
{
    public function __construct(
        public string $ticker,
        public string $name,
    ) {}
}
