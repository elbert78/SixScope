<?php

namespace App\Support;

/**
 * Waits between requests and during backoff. Tests bind a fake so nothing really sleeps.
 */
interface Sleeper
{
    public function sleep(float $seconds): void;
}
