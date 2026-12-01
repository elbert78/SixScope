<?php

namespace Database\Factories;

use App\Models\Stock;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Stock>
 */
class StockFactory extends Factory
{
    public function definition(): array
    {
        $price = fake()->numberBetween(100, 20000);

        return [
            'ticker' => strtoupper(fake()->unique()->lexify('????')),
            'name' => fake()->company().' Tbk',
            'sector' => fake()->randomElement(['Financials', 'Energy', 'Consumer Staples', 'Technology', 'Materials']),
            'description' => fake()->paragraph(),
            'price' => $price,
            'previous_close' => round($price * fake()->randomFloat(3, 0.95, 1.05), 2),
            'market_cap' => fake()->numberBetween(5, 1300) * 1_000_000_000_000,
            'pe_ratio' => fake()->randomFloat(2, 3, 40),
            'dividend_yield' => fake()->randomFloat(4, 0, 8),
            'revenue_growth' => fake()->randomFloat(4, -15, 40),
            'data_date' => now()->toDateString(),
        ];
    }
}
