<?php

namespace App\Models;

use App\Enums\CorporateEventType;
use Database\Factories\CorporateEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A dividend (amount per share), split (ratio such as "2:1") or earnings date of a Stock. Unique per stock, type and date.
 */
class CorporateEvent extends Model
{
    /** @use HasFactory<CorporateEventFactory> */
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'type' => CorporateEventType::class,
            'date' => 'date:Y-m-d',
            'amount' => 'float',
        ];
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }
}
