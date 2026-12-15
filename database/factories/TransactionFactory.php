<?php

namespace Database\Factories;

use App\Enums\TransactionType;
use App\Models\Portfolio;
use App\Models\Stock;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'portfolio_id' => Portfolio::factory(),
            'stock_id' => Stock::factory(),
            'type' => TransactionType::Buy,
            'traded_on' => fake()->dateTimeBetween('-1 year', '-1 day')->format('Y-m-d'),
            'lots' => fake()->numberBetween(1, 20),
            'price' => fake()->numberBetween(100, 20000),
            'fee' => null,
            'notes' => null,
        ];
    }

    public function sell(): static
    {
        return $this->state(['type' => TransactionType::Sell]);
    }
}
