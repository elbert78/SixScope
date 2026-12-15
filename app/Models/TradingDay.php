<?php

namespace App\Models;

use Database\Factories\TradingDayFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * An exception to the weekday rule: an IDX holiday or a weekday Yahoo had no bar for. Weekdays with no row are Trading Days.
 */
class TradingDay extends Model
{
    /** @use HasFactory<TradingDayFactory> */
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'is_trading_day' => 'boolean',
        ];
    }
}
