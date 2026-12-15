<?php

namespace Database\Factories;

use App\Models\Stock;
use App\Models\StockOwnership;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockOwnership>
 */
class StockOwnershipFactory extends Factory
{
    public function definition(): array
    {
        return [
            'stock_id' => Stock::factory(),
            'insiders_pct' => fake()->randomFloat(2, 0, 60),
            'institutions_pct' => fake()->randomFloat(2, 5, 80),
            'institutions_float_pct' => fake()->randomFloat(2, 5, 90),
            'institutions_count' => fake()->numberBetween(1, 300),
            'as_of' => now(),
        ];
    }
}
