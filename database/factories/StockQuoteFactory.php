<?php

namespace Database\Factories;

use App\Models\Stock;
use App\Models\StockQuote;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockQuote>
 */
class StockQuoteFactory extends Factory
{
    public function definition(): array
    {
        $price = fake()->numberBetween(100, 20000);
        $volume = fake()->numberBetween(100_000, 500_000_000);

        return [
            'stock_id' => Stock::factory(),
            'price' => $price,
            'open' => $price,
            'high' => round($price * 1.02, 2),
            'low' => round($price * 0.98, 2),
            'volume' => $volume,
            'value' => $price * $volume,
            'previous_close' => round($price * fake()->randomFloat(3, 0.95, 1.05), 2),
            'as_of' => now(),
        ];
    }
}
