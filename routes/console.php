<?php

use Illuminate\Foundation\DevCommands;
use Illuminate\Support\Facades\Schedule;

// `composer run dev` also runs the scheduler (DATA-14).
DevCommands::artisan('schedule:work', 'schedule');

// Market data has no scheduled job: quotes, ratios, indices, upcoming events, daily and intraday prices, fundamentals and
// holidays all load on request and are written through into their tables.

// News: every 15 minutes, all day, including weekends and holidays (NEWS-1).
// A run is at most 5 feeds x (15 s timeout + one 60 s backoff + 15 s retry), so the overlap lock outlives it.
Schedule::command('news:sync')->everyFifteenMinutes()->withoutOverlapping(10);
