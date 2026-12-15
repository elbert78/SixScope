<?php

return [

    // Yahoo Finance (unofficial, keyless) is the only price provider.
    'yahoo' => [
        // Keep this short: Yahoo answers 429 to full browser user-agent strings and to custom ones (checked 2026-12-15).
        'user_agent' => env('YAHOO_USER_AGENT', 'Mozilla/5.0'),
        // Pause between outbound requests, in milliseconds (skipped when 0).
        'throttle_ms' => (int) env('YAHOO_THROTTLE_MS', 1000),
        'timeout' => (int) env('YAHOO_TIMEOUT', 15),
        // Symbols per batched v7/finance/quote request.
        'quote_batch_size' => 50,
        'backfill_range' => '5y',
    ],

    // CSV files published by github.com/fzn0x/idx (MIT).
    'sources' => [
        'universe_url' => env('UNIVERSE_CSV_URL', 'https://raw.githubusercontent.com/fzn0x/idx/main/data/universe.csv'),
        'holidays_url' => env('HOLIDAYS_CSV_URL', 'https://raw.githubusercontent.com/fzn0x/idx/main/data/holidays.csv'),
        'timeout' => 15,
    ],

    // Seconds to wait before each retry after HTTP 429, a 5xx response or a network error.
    // When the last retry fails the sync gives up and waits for its next scheduled run.
    'backoff_seconds' => [60, 300, 900],

    // Intraday Points are kept for this many Trading Days.
    'intraday_retention_days' => 5,

];
