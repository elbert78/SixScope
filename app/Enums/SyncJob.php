<?php

namespace App\Enums;

/**
 * Every sync job that writes a sync_runs row. The value is the Artisan command that runs it.
 */
enum SyncJob: string
{
    case Universe = 'universe:sync';
    case Calendar = 'calendar:sync';
    case Quotes = 'quotes:sync';
    case DailyPrices = 'prices:sync-daily';
    case Fundamentals = 'fundamentals:sync';
    case News = 'news:sync';
}
