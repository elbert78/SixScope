<?php

namespace App\Models;

use Database\Factories\StockRatioFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The latest value of every Ratio of one Stock (STK-3). A null column is Missing.
 * Percentage Ratios hold percent values (21.0 = 21%); `der` is a plain ratio (0.45 = 0.45x).
 */
class StockRatio extends Model
{
    /** @use HasFactory<StockRatioFactory> */
    use HasFactory;

    /** Every numeric column, in STK-3 order. */
    public const NUMERIC_COLUMNS = [
        'price', 'market_cap',
        'pe', 'pbv', 'ps', 'ev_ebitda', 'earnings_yield',
        'eps', 'bvps', 'dps',
        'roe', 'roa', 'gross_margin', 'operating_margin', 'net_margin',
        'revenue_growth', 'earnings_growth', 'net_income_cagr_3y',
        'der', 'current_ratio', 'total_debt', 'total_cash',
        'dividend_yield', 'payout_ratio',
        'week52_high', 'week52_low', 'avg_volume_3m', 'beta', 'shares_outstanding', 'float_shares',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            ...array_fill_keys(self::NUMERIC_COLUMNS, 'float'),
            'avg_volume_3m' => 'integer',
            'last_ex_dividend_date' => 'date:Y-m-d',
            'as_of' => 'datetime',
        ];
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }
}
