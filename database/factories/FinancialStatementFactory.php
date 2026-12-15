<?php

namespace Database\Factories;

use App\Models\FinancialStatement;
use App\Models\Stock;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinancialStatement>
 */
class FinancialStatementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'stock_id' => Stock::factory(),
            'statement' => 'income',
            'period' => 'annual',
            'period_end' => fake()->unique()->dateTimeBetween('-5 years')->format('Y-m-d'),
            'line_item' => 'net_income',
            'value' => fake()->numberBetween(1, 100) * 1_000_000_000,
        ];
    }

    public function quarterly(): static
    {
        return $this->state(['period' => 'quarterly']);
    }

    public function lineItem(string $statement, string $lineItem): static
    {
        return $this->state(['statement' => $statement, 'line_item' => $lineItem]);
    }
}
