<?php

return [
    'title' => 'Compare stocks',
    'ignored' => '{1} Ignored unknown symbol: :symbols.|[2,*] Ignored unknown symbols: :symbols.',
    'overflow' => '{1} You can compare at most :max stocks; the extra symbol was ignored.|[2,*] You can compare at most :max stocks; the extra :count symbols were ignored.',
    'selected' => 'Selected stocks',
    'none_selected' => 'No stocks selected yet.',
    'remove_named' => 'Remove :ticker',
    'full' => 'You have reached the maximum of :max stocks. Remove one to add another.',
    'add_placeholder' => 'Add a stock (e.g. BBCA)',
    'add_label' => 'Search stocks to compare',
    'select_two' => 'Select at least 2 stocks to compare.',
    'comparison' => 'Comparison',
    'indicator' => 'Indicator',
    'rows' => [
        'price' => 'Price',
        'change' => 'Change',
        'sector' => 'Sector',
    ],
    'best_note' => 'Highlighted cells mark the best value in a row: the lowest P/E, PBV, P/S, EV/EBITDA and DER (positive values only) and the highest of the other ratios. Missing values and ties are not highlighted.',
    'performance' => 'Performance',
    'no_history' => 'Historical price data is not available for the selected stocks.',
    'return_note' => 'Indexed performance (100 = first close in range)',
    'chart_label' => 'Normalised performance chart',
    'without_history' => 'No price history for :tickers; not shown in the chart.',
];
