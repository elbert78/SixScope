<?php

return [

    // Yahoo Finance (unofficial, keyless) is the only price provider.
    'yahoo' => [
        'user_agent' => env('YAHOO_USER_AGENT', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36'),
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
