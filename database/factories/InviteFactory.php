<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Invite;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Invite>
 */
class InviteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'role' => UserRole::Member,
            'token_hash' => Invite::hashToken(Str::random(48)),
            'invited_by' => null,
            'expires_at' => now()->addDays(Invite::VALID_DAYS),
            'accepted_at' => null,
        ];
    }

    public function withToken(string $token): static
    {
        return $this->state(fn () => ['token_hash' => Invite::hashToken($token)]);
    }

    public function expired(): static
    {
        return $this->state(fn () => ['expires_at' => now()->subDay()]);
    }

    public function accepted(): static
    {
        return $this->state(fn () => ['accepted_at' => now()]);
    }
}
