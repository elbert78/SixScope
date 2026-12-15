<?php

namespace App\Support;

/**
 * Chart series colours (DES-5). These mirror the theme tokens in `resources/css/app.css`;
 * the first (or only) series always uses the accent.
 */
final class ChartPalette
{
    /** @var list<string> */
    public const SERIES = ['#6fe3c5', '#f5c451', '#a78bfa', '#f472b6', '#60a5fa'];

    /** Reference lines such as the previous close (the `muted` token). */
    public const REFERENCE = '#9aa7bd';
}
