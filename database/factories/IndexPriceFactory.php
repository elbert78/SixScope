<?php

namespace Database\Factories;

use App\Models\IndexPrice;
use App\Models\MarketIndex;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IndexPrice>
 */
class IndexPriceFactory extends Factory
{
    public function definition(): array
    {
        $close = fake()->randomFloat(2, 700, 8000);

        return [
            'market_index_id' => MarketIndex::factory(),
            'date' => fake()->unique()->dateTimeBetween('-5 years')->format('Y-m-d'),
            'open' => round($close * 0.995, 2),
            'high' => round($close * 1.01, 2),
            'low' => round($close * 0.985, 2),
            'close' => $close,
            'volume' => fake()->numberBetween(1_000_000, 20_000_000_000),
        ];
    }
}
