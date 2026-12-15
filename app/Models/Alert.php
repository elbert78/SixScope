<?php

namespace App\Models;

use App\Enums\AlertStatus;
use App\Enums\AlertType;
use Database\Factories\AlertFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A user's condition on one Stock (ALT-1). `threshold` is a price, a percent, a multiplier or a number of days
 * depending on the type, and null for News alerts.
 *
 * @property AlertType $type
 * @property AlertStatus $status
 * @property string|null $threshold
 */
class Alert extends Model
{
    /** @use HasFactory<AlertFactory> */
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'type' => AlertType::class,
            'status' => AlertStatus::class,
            'threshold' => 'decimal:4',
            'last_triggered_at' => 'datetime',
            'last_triggered_on' => 'date:Y-m-d',
        ];
    }

    public function scopeArmed(Builder $query): void
    {
        $query->where('status', AlertStatus::Armed->value);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }
}
