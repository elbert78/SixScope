<?php

namespace App\Models;

use Database\Factories\IntradayPointFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One stored price and cumulative volume for a Stock or an index at a Quote sync. Exactly one of stock_id and market_index_id is set.
 */
class IntradayPoint extends Model
{
    /** @use HasFactory<IntradayPointFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'price' => 'float',
            'volume' => 'integer',
            'as_of' => 'datetime',
        ];
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }

    public function marketIndex(): BelongsTo
    {
        return $this->belongsTo(MarketIndex::class);
    }
}
