<?php

namespace Database\Factories;

use App\Models\Portfolio;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Portfolio>
 */
class PortfolioFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->words(2, true),
            'buy_fee_pct' => Portfolio::DEFAULT_BUY_FEE_PCT,
            'sell_fee_pct' => Portfolio::DEFAULT_SELL_FEE_PCT,
            'dividend_tax_pct' => Portfolio::DEFAULT_DIVIDEND_TAX_PCT,
        ];
    }
}
