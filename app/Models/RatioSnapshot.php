<?php

namespace App\Models;

use Database\Factories\RatioSnapshotFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The Ratios of one Stock on one Trading Day. Builds the valuation history (STK-6).
 */
class RatioSnapshot extends Model
{
    /** @use HasFactory<RatioSnapshotFactory> */
    use HasFactory;

    public $timestamps = false;

    /** Ratio columns a snapshot keeps. */
    public const COLUMNS = ['price', 'pe', 'pbv', 'ps', 'roe', 'dividend_yield', 'ev_ebitda', 'earnings_yield', 'eps', 'bvps'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            ...array_fill_keys(self::COLUMNS, 'float'),
            'date' => 'date:Y-m-d',
        ];
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }
}
