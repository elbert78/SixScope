<?php

namespace App\Enums;

/** Which stocks the Calendar lists events for (CAL-1). IDX holidays are market-wide and always listed. */
enum CalendarScope: string
{
    case All = 'all';
    case Watchlist = 'watchlist';
    case Portfolio = 'portfolio';
}
