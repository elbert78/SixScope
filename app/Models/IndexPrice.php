<?php

namespace App\Models;

use Database\Factories\IndexPriceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IndexPrice extends Model
{
    /** @use HasFactory<IndexPriceFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'open' => 'float',
            'high' => 'float',
            'low' => 'float',
            'close' => 'float',
            'volume' => 'integer',
        ];
    }

    public function marketIndex(): BelongsTo
    {
        return $this->belongsTo(MarketIndex::class);
    }
}
