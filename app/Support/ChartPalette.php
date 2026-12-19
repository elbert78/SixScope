<?php

namespace App\Support;

/**
 * Chart series colours (DES-5). These mirror the theme tokens in `resources/css/app.css`;
 * the first (or only) series always uses the accent.
 */
final class ChartPalette
{
    /**
     * Accent, orange, purple, blue, pink (the `accent` and `chart-*` tokens).
     *
     * @var list<string>
     */
    public const SERIES = ['#2ee59d', '#ffa94d', '#bd96ff', '#78b7ff', '#f195cc'];

    /** Reference lines such as the previous close (the `muted` token). */
    public const REFERENCE = '#b5b5b9';
}
