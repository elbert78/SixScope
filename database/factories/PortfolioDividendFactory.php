<?php

namespace Database\Factories;

use App\Enums\DividendStatus;
use App\Models\Portfolio;
use App\Models\PortfolioDividend;
use App\Models\Stock;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PortfolioDividend>
 */
class PortfolioDividendFactory extends Factory
{
    public function definition(): array
    {
        $shares = fake()->numberBetween(1, 50) * 100;
        $amount = fake()->numberBetween(10, 500);
        $gross = $shares * $amount;

        return [
            'portfolio_id' => Portfolio::factory(),
            'stock_id' => Stock::factory(),
            'ex_date' => fake()->dateTimeBetween('-1 year', '-1 day')->format('Y-m-d'),
            'shares' => $shares,
            'amount_per_share' => $amount,
            'gross' => $gross,
            'tax' => $gross * 0.1,
            'net' => $gross * 0.9,
            'status' => DividendStatus::Expected,
        ];
    }

    public function edited(): static
    {
        return $this->state(['status' => DividendStatus::Edited]);
    }
}
