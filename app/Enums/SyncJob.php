<?php

namespace App\Enums;

/**
 * Every sync job that writes a sync_runs row. The value is the Artisan command that runs it.
 * Market data has no job: it loads on request (MarketSnapshotService, PriceHistoryService, StockFundamentalsService).
 */
enum SyncJob: string
{
    case News = 'news:sync';
}
