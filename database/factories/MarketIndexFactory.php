<?php

namespace Database\Factories;

use App\Models\MarketIndex;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MarketIndex>
 */
class MarketIndexFactory extends Factory
{
    public function definition(): array
    {
        $value = fake()->randomFloat(2, 700, 8000);

        return [
            'symbol' => '^'.strtoupper(fake()->unique()->lexify('????')),
            'name' => fake()->words(2, true),
            'value' => $value,
            'previous_close' => round($value * fake()->randomFloat(3, 0.98, 1.02), 2),
            'data_date' => now()->toDateString(),
            'as_of' => now(),
        ];
    }
}
