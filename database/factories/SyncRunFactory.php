<?php

namespace Database\Factories;

use App\Enums\SyncJob;
use App\Enums\SyncStatus;
use App\Models\SyncRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SyncRun>
 */
class SyncRunFactory extends Factory
{
    public function definition(): array
    {
        $startedAt = now()->subMinutes(fake()->numberBetween(1, 600));

        return [
            'job' => fake()->randomElement(SyncJob::cases()),
            'started_at' => $startedAt,
            'finished_at' => $startedAt->copy()->addSeconds(30),
            'status' => SyncStatus::Succeeded,
            'rows_changed' => fake()->numberBetween(0, 1000),
            'error' => null,
        ];
    }

    public function failed(string $error = 'Yahoo Finance responded with HTTP 429.'): static
    {
        return $this->state(['status' => SyncStatus::Failed, 'error' => $error]);
    }
}
