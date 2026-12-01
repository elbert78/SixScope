<?php

namespace Database\Factories;

use App\Models\SavedScreen;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SavedScreen>
 */
class SavedScreenFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->unique()->words(3, true),
            'filters' => ['pe_max' => 15, 'dividend_yield_min' => 3],
            'sort_by' => 'market_cap',
            'sort_direction' => 'desc',
        ];
    }
}
