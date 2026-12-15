<?php

namespace App\Models;

use App\Models\Concerns\HasPriceChange;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property-read float|null $price_change
 * @property-read float|null $price_change_percent
 */
class MarketIndex extends Model
{
    use HasFactory, HasPriceChange;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'value' => 'float',
            'previous_close' => 'float',
            'data_date' => 'date',
            'as_of' => 'datetime',
        ];
    }

    protected function latestLevel(): ?float
    {
        return $this->value === null ? null : (float) $this->value;
    }

    public function prices(): HasMany
    {
        return $this->hasMany(IndexPrice::class);
    }

    public function intradayPoints(): HasMany
    {
        return $this->hasMany(IntradayPoint::class);
    }
}
