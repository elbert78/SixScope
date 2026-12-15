<?php

/*
| Sidebar navigation (NAV-1). An item shows only when its named route exists, so later
| phases add a route and the item appears. Labels come from the `nav` lang files under `items.<key>`.
|
| Item keys: key, route, icon, active (route name patterns), admin (Admin role only).
*/

return [
    'groups' => [
        'main' => [
            ['key' => 'overview', 'route' => 'home', 'icon' => 'home', 'active' => ['home']],
            ['key' => 'markets', 'route' => 'markets', 'icon' => 'chart-bar', 'active' => ['markets', 'markets.*']],
            ['key' => 'screener', 'route' => 'screener', 'icon' => 'funnel', 'active' => ['screener']],
            ['key' => 'compare', 'route' => 'compare', 'icon' => 'scale', 'active' => ['compare']],
        ],
        'mine' => [
            ['key' => 'watchlist', 'route' => 'watchlist', 'icon' => 'star', 'active' => ['watchlist']],
            ['key' => 'portfolio', 'route' => 'portfolio', 'icon' => 'briefcase', 'active' => ['portfolio', 'portfolio.*']],
            ['key' => 'alerts', 'route' => 'alerts', 'icon' => 'bell', 'active' => ['alerts', 'alerts.*']],
        ],
        'info' => [
            ['key' => 'news', 'route' => 'news', 'icon' => 'newspaper', 'active' => ['news', 'news.*']],
            ['key' => 'calendar', 'route' => 'calendar', 'icon' => 'calendar', 'active' => ['calendar', 'calendar.*']],
        ],
    ],

    'footer' => [
        ['key' => 'settings', 'route' => 'settings', 'icon' => 'cog', 'active' => ['settings']],
        ['key' => 'admin', 'route' => 'admin.users', 'icon' => 'shield', 'active' => ['admin.*'], 'admin' => true],
    ],
];
