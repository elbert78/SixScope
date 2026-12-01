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
        return [
            'stock_id' => Stock::factory(),
            'date' => fake()->unique()->dateTimeBetween('-5 years')->format('Y-m-d'),
            'close' => fake()->randomFloat(2, 100, 20000),
        ];
    }
}
