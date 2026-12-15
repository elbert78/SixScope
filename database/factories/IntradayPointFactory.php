<?php

namespace Database\Factories;

use App\Models\IntradayPoint;
use App\Models\MarketIndex;
use App\Models\Stock;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IntradayPoint>
 */
class IntradayPointFactory extends Factory
{
    public function definition(): array
    {
        return [
            'stock_id' => Stock::factory(),
            'market_index_id' => null,
            'price' => fake()->numberBetween(100, 20000),
            'volume' => fake()->numberBetween(100_000, 500_000_000),
            'as_of' => fake()->unique()->dateTimeBetween('-5 days'),
        ];
    }

    public function forIndex(?MarketIndex $index = null): static
    {
        return $this->state(fn () => [
            'stock_id' => null,
            'market_index_id' => $index?->id ?? MarketIndex::factory(),
        ]);
    }
}
