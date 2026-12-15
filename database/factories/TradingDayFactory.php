<?php

namespace Database\Factories;

use App\Models\TradingDay;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TradingDay>
 */
class TradingDayFactory extends Factory
{
    public function definition(): array
    {
        return [
            'date' => fake()->unique()->dateTimeBetween('-1 year', '+1 year')->format('Y-m-d'),
            'is_trading_day' => false,
            'reason' => fake()->words(3, true),
        ];
    }
}
