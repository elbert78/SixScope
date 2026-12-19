<?php

namespace Database\Factories;

use App\Models\Stock;
use App\Models\StockRatio;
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
            'industry' => fake()->randomElement(['Regional Banks', 'Coal', 'Wireless Telecommunications', 'Food: Major Diversified', 'Precious Metals']),
            'is_lq45' => false,
            'is_active' => true,
            'added_by' => null,
            'description' => fake()->paragraph(),
            'price' => $price,
            'previous_close' => round($price * fake()->randomFloat(3, 0.95, 1.05), 2),
            'market_cap' => fake()->numberBetween(5, 1300) * 1_000_000_000_000,
            'data_date' => now()->toDateString(),
            'as_of' => now(),
        ];
    }

    /**
     * Also creates the stock's StockRatio row (the latest Ratios), with the given overrides.
     *
     * @param  array<string, mixed>  $ratios
     */
    public function withRatios(array $ratios = []): static
    {
        return $this->afterCreating(function (Stock $stock) use ($ratios): void {
            StockRatio::factory()->create($ratios + ['stock_id' => $stock->id, 'price' => $stock->price]);
        });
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
