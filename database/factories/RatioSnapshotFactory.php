<?php

namespace Database\Factories;

use App\Models\RatioSnapshot;
use App\Models\Stock;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RatioSnapshot>
 */
class RatioSnapshotFactory extends Factory
{
    public function definition(): array
    {
        return [
            'stock_id' => Stock::factory(),
            'date' => fake()->unique()->dateTimeBetween('-5 years')->format('Y-m-d'),
            'price' => fake()->numberBetween(100, 20000),
            'pe' => fake()->randomFloat(2, 3, 40),
            'pbv' => fake()->randomFloat(2, 0.3, 8),
            'ps' => fake()->randomFloat(2, 0.3, 10),
            'roe' => fake()->randomFloat(2, 2, 30),
            'dividend_yield' => fake()->randomFloat(2, 0, 8),
            'ev_ebitda' => fake()->randomFloat(2, 2, 20),
            'earnings_yield' => fake()->randomFloat(2, 2, 30),
            'eps' => fake()->randomFloat(2, 10, 1000),
            'bvps' => fake()->randomFloat(2, 100, 5000),
        ];
    }
}
