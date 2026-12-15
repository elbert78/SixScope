<?php

namespace App\Models;

use Database\Factories\PortfolioFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A named set of Transactions owned by one user, with its own fee rates and dividend tax rate (PF-1).
 * Rates are percentages: 0.15 means 0.15%.
 *
 * @property string $buy_fee_pct
 * @property string $sell_fee_pct
 * @property string $dividend_tax_pct
 */
class Portfolio extends Model
{
    /** @use HasFactory<PortfolioFactory> */
    use HasFactory;

    public const DEFAULT_BUY_FEE_PCT = '0.15';

    public const DEFAULT_SELL_FEE_PCT = '0.25';

    public const DEFAULT_DIVIDEND_TAX_PCT = '10';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'buy_fee_pct' => 'decimal:4',
            'sell_fee_pct' => 'decimal:4',
            'dividend_tax_pct' => 'decimal:4',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function dividends(): HasMany
    {
        return $this->hasMany(PortfolioDividend::class);
    }
}
