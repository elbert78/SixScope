<?php

return [

    // RSS feeds polled every 15 minutes (NEWS-1). The key is stored in news_items.source.
    'feeds' => [
        'cnbc' => ['name' => 'CNBC Indonesia Market', 'url' => 'https://www.cnbcindonesia.com/market/rss'],
        'kontan' => ['name' => 'Kontan Investasi', 'url' => 'https://investasi.kontan.co.id/rss'],
        'idx' => ['name' => 'IDX Channel', 'url' => 'https://www.idxchannel.com/rss'],
        'detik' => ['name' => 'Detik Finance', 'url' => 'https://finance.detik.com/rss'],
        'antara' => ['name' => 'Antara Ekonomi-Bisnis', 'url' => 'https://www.antaranews.com/rss/ekonomi-bisnis.xml'],
    ],

    'user_agent' => env('NEWS_USER_AGENT', 'Mozilla/5.0 (compatible; SixScope/2.0; +https://sixscope.app)'),
    'timeout' => (int) env('NEWS_TIMEOUT', 15),

    // Seconds to wait before each retry after HTTP 429, a 5xx response or a network error.
    // One short retry only: a slow feed must not hold up the 15-minute cycle (the next run retries anyway).
    'backoff_seconds' => [60],

    // NEWS-7: News Items older than this many days are deleted after each sync.
    'retention_days' => 90,

    // NEWS-2: snippets are cut on a word boundary and end with an ellipsis.
    'snippet_length' => 300,

    // The Overview card lists Watchlist stock items first, but only items this recent (days);
    // older items sort by publish time alone so a stale story never outranks fresh news.
    'watchlist_priority_days' => 7,

    'tagging' => [
        // NEWS-4: a short name (company name without PT, Tbk, (Persero)) tags only when it has at least
        // this many words, or at least this many characters.
        'short_name_min_words' => 2,
        'short_name_min_chars' => 5,

        // NEWS-4 stoplist: tickers that are also common English or Indonesian words or acronyms.
        // These never tag on the ticker match (the stock can still tag on its short name).
        // Edit freely: add a code when a ticker produces false matches, remove it when a real one is missed.
        'ticker_stoplist' => [
            'BANK', 'BEST', 'BOLA', 'BUMI', 'CASH', 'CITY', 'COAL', 'DATA', 'DEAL', 'EAST',
            'FAST', 'FOOD', 'GAME', 'GOLD', 'GOOD', 'HEAL', 'HOPE', 'JAVA', 'KING', 'LAND',
            'LIFE', 'LUCK', 'MAIN', 'MARK', 'MEGA', 'NICE', 'PLAN', 'POOL', 'POWR', 'PURE',
            'RICH', 'RISE', 'SAFE', 'SAME', 'SHIP', 'SOFA', 'STAR', 'TOYS', 'TRUE', 'WIFI',
            'WINS', 'WOOD', 'ZONE',
        ],
    ],

    // NEWS-5: a headline matching any of these (case-insensitive, whole word or phrase) is a Listing Event.
    'listing_keywords' => [
        // English
        'IPO', 'initial public offering', 'listing', 'delisting', 'delist', 'suspension', 'suspended', 'relisting',
        // Indonesian
        'listing perdana', 'pencatatan perdana', 'penawaran umum perdana', 'suspensi',
        'penghentian sementara', 'gembok', 'cabut suspensi', 'UMA',
    ],

];
