<?php

return [

    // Yahoo Finance (unofficial, keyless) provides daily and intraday charts, statements, ownership and events.
    // It is called inside web requests, so there is no backoff: a failure throws at once and starts a cooldown.
    'yahoo' => [
        // Keep this short: Yahoo answers 429 to full browser user-agent strings and to custom ones (checked 2026-12-15).
        'user_agent' => env('YAHOO_USER_AGENT', 'Mozilla/5.0'),
        // Pause between outbound requests, in milliseconds (skipped when 0).
        'throttle_ms' => (int) env('YAHOO_THROTTLE_MS', 200),
        'connect_timeout' => (int) env('YAHOO_CONNECT_TIMEOUT', 3),
        'timeout' => (int) env('YAHOO_TIMEOUT', 8),
        // Seconds to wait before each retry of a failed request (none: fail fast).
        'backoff_seconds' => [],
        // After a failure every Yahoo call fails at once for this many seconds.
        'cooldown_seconds' => (int) env('YAHOO_COOLDOWN_SECONDS', 60),
        'backfill_range' => '5y',
    ],

    // Daily bars are fetched from Yahoo on request when the stored ones miss the latest completed Trading Day.
    'history' => [
        // A subject checked within this many seconds is not fetched again.
        'check_seconds' => (int) env('HISTORY_CHECK_SECONDS', 600),
        // After a failed fetch the subject is left alone for this many seconds.
        'failure_seconds' => (int) env('HISTORY_FAILURE_SECONDS', 900),
        // Most Yahoo fetches one ensureMany() call makes (a Portfolio or Compare page).
        'max_fetches_per_request' => 10,
        // Fundamentals older than this many hours are fetched when a Stock page opens.
        'fundamentals_hours' => 24,
        // After a failed fundamentals fetch the stock is left alone for this many seconds.
        'fundamentals_failure_seconds' => 1800,
    ],

    // 1D and 1W charts: Yahoo 5-minute bars (about 10 minutes delayed) cached for this many seconds.
    'intraday_cache_seconds' => (int) env('INTRADAY_CACHE_SECONDS', 120),

    // TradingView scanner (unofficial, keyless, about 10 minutes delayed): quotes, ratios, sector and indices,
    // fetched on request when the stored snapshot is older than ttl_seconds. There is no scheduled quote sync.
    'tradingview' => [
        'url' => env('TRADINGVIEW_SCAN_URL', 'https://scanner.tradingview.com/indonesia/scan'),
        'user_agent' => env('TRADINGVIEW_USER_AGENT', 'Mozilla/5.0'),
        'timeout' => (int) env('TRADINGVIEW_TIMEOUT', 10),
        'ttl_seconds' => (int) env('TRADINGVIEW_TTL_SECONDS', 120),
        'failure_backoff_seconds' => (int) env('TRADINGVIEW_FAILURE_BACKOFF_SECONDS', 60),
        // A response with fewer stocks is treated as partial and never deactivates the Universe.
        'complete_rows' => 500,
    ],

    // Set false to stop requests from refreshing market data (tests do).
    'live_refresh' => (bool) env('MARKET_DATA_LIVE_REFRESH', true),

    // CSV files published by github.com/fzn0x/idx (MIT).
    'sources' => [
        'holidays_url' => env('HOLIDAYS_CSV_URL', 'https://raw.githubusercontent.com/fzn0x/idx/main/data/holidays.csv'),
        'timeout' => 6,
    ],

    // Holidays are reloaded on request when the stored ones are older than this many days.
    'holidays_refresh_days' => 7,

];
