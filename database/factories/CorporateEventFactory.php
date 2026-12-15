<?php

namespace Database\Factories;

use App\Enums\CorporateEventType;
use App\Models\CorporateEvent;
use App\Models\Stock;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CorporateEvent>
 */
class CorporateEventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'stock_id' => Stock::factory(),
            'type' => CorporateEventType::Dividend,
            'date' => fake()->unique()->dateTimeBetween('-5 years')->format('Y-m-d'),
            'amount' => fake()->randomFloat(2, 1, 500),
            'ratio' => null,
        ];
    }

    public function split(string $ratio = '2:1'): static
    {
        return $this->state(['type' => CorporateEventType::Split, 'amount' => null, 'ratio' => $ratio]);
    }
}
