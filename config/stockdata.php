<?php

return [

    // "demo" (deterministic generated data) or "yahoo" (unofficial, keyless).
    'provider' => env('STOCK_DATA_PROVIDER', 'demo'),

    'yahoo' => [
        'user_agent' => env('YAHOO_USER_AGENT', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36'),
        // Pause between outbound requests, in milliseconds (skipped when 0).
        'throttle_ms' => (int) env('YAHOO_THROTTLE_MS', 1000),
        'timeout' => (int) env('YAHOO_TIMEOUT', 15),
        'history_range' => '5y',
    ],

];
