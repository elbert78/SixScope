<?php

namespace Database\Factories;

use App\Models\Stock;
use App\Models\StockPrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockPrice>
 */
class StockPriceFactory extends Factory
{
    public function definition(): array
    {
        $close = fake()->randomFloat(2, 100, 20000);

        return [
            'stock_id' => Stock::factory(),
            'date' => fake()->unique()->dateTimeBetween('-5 years')->format('Y-m-d'),
            'open' => round($close * 0.99, 2),
            'high' => round($close * 1.02, 2),
            'low' => round($close * 0.97, 2),
            'close' => $close,
            'volume' => fake()->numberBetween(100_000, 500_000_000),
        ];
    }
}
