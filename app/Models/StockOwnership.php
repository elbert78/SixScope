<?php

namespace App\Models;

use Database\Factories\StockOwnershipFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Yahoo majorHoldersBreakdown for one Stock. Percentages are percent values (12.5 = 12.5%).
 */
class StockOwnership extends Model
{
    /** @use HasFactory<StockOwnershipFactory> */
    use HasFactory;

    protected $table = 'stock_ownership';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'insiders_pct' => 'float',
            'institutions_pct' => 'float',
            'institutions_float_pct' => 'float',
            'institutions_count' => 'integer',
            'as_of' => 'datetime',
        ];
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }
}
