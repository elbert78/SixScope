<?php

namespace App\Services\StockData;

use Carbon\CarbonImmutable;

/**
 * One Quote from a provider. `asOf` is the provider's own time, never the time of the sync.
 */
final readonly class Quote
{
    public function __construct(
        public string $symbol,
        public ?string $name,
        public float $price,
        public ?float $open,
        public ?float $high,
        public ?float $low,
        public ?int $volume,
        public ?float $value,
        public ?float $previousClose,
        public ?float $marketCap,
        public ?float $trailingPe,
        public ?float $priceToBook,
        public CarbonImmutable $asOf,
    ) {}
}
