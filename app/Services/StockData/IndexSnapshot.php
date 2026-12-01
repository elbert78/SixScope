<?php

namespace App\Services\StockData;

use Carbon\CarbonImmutable;

final readonly class IndexSnapshot
{
    public function __construct(
        public string $symbol,
        public ?float $value,
        public ?float $previousClose,
        public ?CarbonImmutable $dataDate,
    ) {}
}
