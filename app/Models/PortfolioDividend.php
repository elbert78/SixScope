<?php

namespace App\Models;

use App\Enums\DividendStatus;
use Database\Factories\PortfolioDividendFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * An Expected Dividend of a Portfolio holding (PF-5). Soft-deleted when the user deletes it, so the sync does not re-create it.
 *
 * @property DividendStatus $status
 */
class PortfolioDividend extends Model
{
    /** @use HasFactory<PortfolioDividendFactory> */
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'ex_date' => 'date:Y-m-d',
            'shares' => 'integer',
            'amount_per_share' => 'decimal:6',
            'gross' => 'decimal:2',
            'tax' => 'decimal:2',
            'net' => 'decimal:2',
            'status' => DividendStatus::class,
        ];
    }

    public function portfolio(): BelongsTo
    {
        return $this->belongsTo(Portfolio::class);
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }
}
