<?php

use App\Services\MarketData\TradingCalendar;
use Illuminate\Foundation\DevCommands;
use Illuminate\Support\Facades\Schedule;

// `composer run dev` also runs the scheduler (DATA-14).
DevCommands::artisan('schedule:work', 'schedule');

$timezone = TradingCalendar::TIMEZONE;
$isTradingDay = fn (): bool => app(TradingCalendar::class)->isTradingDay(app(TradingCalendar::class)->today());

// Universe and holidays: weekly, Sunday 06:00 WIB (DATA-2, DATA-9).
Schedule::command('universe:sync')->weeklyOn(0, '06:00')->timezone($timezone)->withoutOverlapping(120);
Schedule::command('calendar:sync')->weeklyOn(0, '06:00')->timezone($timezone)->withoutOverlapping(120);

// Quotes: every 15 minutes from 09:00 to 16:15 WIB on Trading Days (DATA-6).
Schedule::command('quotes:sync')
    ->timezone($timezone) // before between(): the interval is read in the timezone set at that point
    ->everyFifteenMinutes()
    ->weekdays()
    ->between('09:00', '16:15')
    ->when($isTradingDay)
    ->withoutOverlapping(30);

// Daily bars, events, backfill and Intraday Point pruning at 16:30 WIB on Trading Days (DATA-7).
Schedule::command('prices:sync-daily')
    ->weekdays()
    ->dailyAt('16:30')
    ->timezone($timezone)
    ->when($isTradingDay)
    ->withoutOverlapping(180);

// Fundamentals (Ratios, statements, ownership, event dates) and the Ratio Snapshot at 19:00 WIB on Trading Days (DATA-8).
// About 955 stocks x 2 requests at 1 request per second runs ~32 minutes, so the overlap lock outlives it.
Schedule::command('fundamentals:sync')
    ->weekdays()
    ->dailyAt('19:00')
    ->timezone($timezone)
    ->when($isTradingDay)
    ->withoutOverlapping(240);

// News: every 15 minutes, all day, including weekends and holidays (NEWS-1).
// A run is at most 5 feeds x (15 s timeout + one 60 s backoff + 15 s retry), so the overlap lock outlives it.
Schedule::command('news:sync')->everyFifteenMinutes()->withoutOverlapping(10);
