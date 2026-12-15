<?php

namespace Database\Factories;

use App\Models\Stock;
use App\Models\StockRatio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockRatio>
 */
class StockRatioFactory extends Factory
{
    public function definition(): array
    {
        $price = fake()->numberBetween(100, 20000);
        $eps = round($price / fake()->randomFloat(2, 5, 30), 2);

        return [
            'stock_id' => Stock::factory(),
            'price' => $price,
            'market_cap' => fake()->numberBetween(5, 1300) * 1_000_000_000_000,
            'pe' => round($price / $eps, 4),
            'pbv' => fake()->randomFloat(2, 0.3, 8),
            'ps' => fake()->randomFloat(2, 0.3, 10),
            'ev_ebitda' => fake()->randomFloat(2, 2, 20),
            'earnings_yield' => round($eps / $price * 100, 4),
            'eps' => $eps,
            'bvps' => round($price / fake()->randomFloat(2, 0.5, 5), 2),
            'dps' => round($price * 0.03, 2),
            'roe' => fake()->randomFloat(2, 2, 30),
            'roa' => fake()->randomFloat(2, 1, 15),
            'gross_margin' => fake()->randomFloat(2, 10, 60),
            'operating_margin' => fake()->randomFloat(2, 5, 40),
            'net_margin' => fake()->randomFloat(2, 2, 30),
            'revenue_growth' => fake()->randomFloat(2, -15, 40),
            'earnings_growth' => fake()->randomFloat(2, -30, 60),
            'net_income_cagr_3y' => fake()->randomFloat(2, -10, 30),
            'der' => fake()->randomFloat(2, 0.1, 2),
            'current_ratio' => fake()->randomFloat(2, 0.5, 4),
            'total_debt' => fake()->numberBetween(1, 100) * 1_000_000_000,
            'total_cash' => fake()->numberBetween(1, 100) * 1_000_000_000,
            'dividend_yield' => fake()->randomFloat(2, 0, 8),
            'payout_ratio' => fake()->randomFloat(2, 0, 90),
            'last_ex_dividend_date' => null,
            'week52_high' => $price * 1.2,
            'week52_low' => $price * 0.8,
            'avg_volume_3m' => fake()->numberBetween(100_000, 50_000_000),
            'beta' => fake()->randomFloat(2, 0.3, 1.8),
            'shares_outstanding' => fake()->numberBetween(1, 100) * 1_000_000_000,
            'float_shares' => fake()->numberBetween(1, 50) * 1_000_000_000,
            'as_of' => now(),
        ];
    }
}
