<?php

namespace Database\Factories;

use App\Models\Stock;
use App\Models\User;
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
            'industry' => fake()->randomElement(['Banks - Regional', 'Coal', 'Telecom Services', 'Packaged Foods', 'Gold']),
            'is_lq45' => false,
            'is_active' => true,
            'added_by' => null,
            'description' => fake()->paragraph(),
            'price' => $price,
            'previous_close' => round($price * fake()->randomFloat(3, 0.95, 1.05), 2),
            'market_cap' => fake()->numberBetween(5, 1300) * 1_000_000_000_000,
            'pe_ratio' => fake()->randomFloat(2, 3, 40),
            'pb_ratio' => fake()->randomFloat(2, 0.3, 8),
            'dividend_yield' => fake()->randomFloat(4, 0, 8),
            'revenue_growth' => fake()->randomFloat(4, -15, 40),
            'data_date' => now()->toDateString(),
            'as_of' => now(),
        ];
    }

    public function lq45(): static
    {
        return $this->state(['is_lq45' => true]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    public function addedBy(User $user): static
    {
        return $this->state(['added_by' => $user->id]);
    }
}
