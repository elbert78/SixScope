<?php

namespace App\Services\StockData;

final readonly class Holiday
{
    public function __construct(
        public string $date,
        public string $name,
    ) {}
}
