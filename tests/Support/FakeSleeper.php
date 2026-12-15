<?php

namespace Tests\Support;

use App\Support\Sleeper;

class FakeSleeper implements Sleeper
{
    /** @var list<float> */
    public array $sleeps = [];

    public function sleep(float $seconds): void
    {
        $this->sleeps[] = $seconds;
    }
}
