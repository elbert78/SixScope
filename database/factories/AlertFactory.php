<?php

namespace Database\Factories;

use App\Enums\AlertStatus;
use App\Enums\AlertType;
use App\Models\Alert;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Alert>
 */
class AlertFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'stock_id' => Stock::factory(),
            'type' => AlertType::PriceAbove,
            'threshold' => fake()->numberBetween(100, 20000),
            'status' => AlertStatus::Armed,
            'last_triggered_at' => null,
            'last_triggered_on' => null,
        ];
    }

    public function ofType(AlertType $type, ?float $threshold = null): static
    {
        return $this->state(['type' => $type, 'threshold' => $type === AlertType::News ? null : $threshold]);
    }

    public function status(AlertStatus $status): static
    {
        return $this->state(['status' => $status]);
    }
}
