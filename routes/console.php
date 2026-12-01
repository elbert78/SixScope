<?php

use Illuminate\Support\Facades\Schedule;

// IDX closes at 16:00 WIB; refresh once per trading day after close.
Schedule::command('stocks:sync')
    ->weekdays()
    ->dailyAt('17:00')
    ->timezone('Asia/Jakarta');
