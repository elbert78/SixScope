<?php

namespace App\Enums;

/** What a Calendar entry is (CAL-1). */
enum CalendarEntryType: string
{
    case ExDividend = 'ex_dividend';
    case Earnings = 'earnings';
    case Holiday = 'holiday';
}
