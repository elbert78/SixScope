<?php

namespace App\Enums;

/** The Alert types of ALT-1. The value is stored in alerts.type and in the notification payload. */
enum AlertType: string
{
    case PriceAbove = 'price_above';
    case PriceBelow = 'price_below';
    case DailyMove = 'daily_move';
    case VolumeSpike = 'volume_spike';
    case ExDividendSoon = 'ex_dividend_soon';
    case News = 'news';

    /** Fires once, then the Alert is disarmed until the user re-arms it (ALT-4). */
    public function firesOnce(): bool
    {
        return in_array($this, [self::PriceAbove, self::PriceBelow, self::ExDividendSoon], true);
    }

    /** Fires at most once per stock per Trading Day and stays armed (ALT-4). */
    public function firesOncePerDay(): bool
    {
        return $this === self::DailyMove || $this === self::VolumeSpike;
    }
}
