<?php

namespace App\Models;

use Database\Factories\StockQuoteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The latest Quote of one Stock. `as_of` is the provider's time (Yahoo regularMarketTime), not the sync time.
 */
class StockQuote extends Model
{
    /** @use HasFactory<StockQuoteFactory> */
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'price' => 'float',
            'open' => 'float',
            'high' => 'float',
            'low' => 'float',
            'volume' => 'integer',
            'value' => 'float',
            'previous_close' => 'float',
            'as_of' => 'datetime',
        ];
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }
}
