<?php

namespace App\Models;

use App\Enums\TransactionType;
use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A buy or a sell of one Stock in a Portfolio (PF-2). `fee` is the user's override amount; when null the
 * Portfolio's fee rate applies (see PortfolioCalculator::fee()).
 *
 * @property TransactionType $type
 * @property int $lots
 * @property string $price
 * @property string|null $fee
 */
class Transaction extends Model
{
    /** @use HasFactory<TransactionFactory> */
    use HasFactory;

    /** Shares per Lot on IDX. */
    public const SHARES_PER_LOT = 100;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'traded_on' => 'date:Y-m-d',
            'lots' => 'integer',
            'price' => 'decimal:2',
            'fee' => 'decimal:2',
        ];
    }

    public function shares(): int
    {
        return $this->lots * self::SHARES_PER_LOT;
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
