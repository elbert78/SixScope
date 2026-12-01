<?php

namespace App\Models;

use App\Models\Concerns\HasPriceChange;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
        ];
    }

    protected function latestLevel(): ?float
    {
        return $this->value === null ? null : (float) $this->value;
    }
}
