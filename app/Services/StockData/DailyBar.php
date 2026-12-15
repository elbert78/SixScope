<?php

namespace App\Services\StockData;

final readonly class DailyBar
{
    public function __construct(
        public string $date,
        public ?float $open,
        public ?float $high,
        public ?float $low,
        public float $close,
        public ?int $volume,
    ) {}
}
