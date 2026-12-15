<?php

namespace App\Models;

use Database\Factories\FinancialStatementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line item of one statement (`income`, `balance` or `cashflow`) for one period (`quarterly` or `annual`).
 * Line items are snake_case keys such as `total_revenue`, `net_income`, `total_assets`, `total_equity`, `operating_cash_flow`.
 */
class FinancialStatement extends Model
{
    /** @use HasFactory<FinancialStatementFactory> */
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'period_end' => 'date:Y-m-d',
            'value' => 'float',
        ];
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }
}
