<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\InviteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable(['email', 'role', 'token_hash', 'invited_by', 'expires_at', 'accepted_at'])]
class Invite extends Model
{
    /** @use HasFactory<InviteFactory> */
    use HasFactory;

    public const VALID_DAYS = 7;

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    /**
     * Create an invite and return it with its raw token (only ever available here).
     *
     * @return array{0: Invite, 1: string}
     */
    public static function issue(string $email, UserRole $role, ?User $invitedBy = null): array
    {
        $token = Str::random(48);

        $invite = static::create([
            'email' => Str::lower($email),
            'role' => $role,
            'token_hash' => static::hashToken($token),
            'invited_by' => $invitedBy?->getKey(),
            'expires_at' => now()->addDays(self::VALID_DAYS),
        ]);

        return [$invite, $token];
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function findValidByToken(string $token): ?self
    {
        return static::query()
            ->where('token_hash', static::hashToken($token))
            ->pending()
            ->first();
    }

    /**
     * @param  Builder<Invite>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->whereNull('accepted_at')->where('expires_at', '>', now());
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }
}
