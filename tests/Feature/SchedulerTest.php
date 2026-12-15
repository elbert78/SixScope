<?php

namespace Tests\Feature;

use App\Models\TradingDay;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\DevCommands;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Facade;
use Tests\Support\FakesMarketData;
use Tests\TestCase;

class SchedulerTest extends TestCase
{
    use FakesMarketData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpMarketData();
        Artisan::all();
    }

    /**
     * Builds the schedule afresh at $datetime, as every `schedule:run` does (between() reads the clock when it is defined).
     */
    private function event(string $command, ?string $datetime = null): Event
    {
        if ($datetime !== null) {
            $this->travelTo(CarbonImmutable::parse($datetime, 'Asia/Jakarta'));
        }

        $this->app->forgetInstance(Schedule::class);
        Facade::clearResolvedInstance(Schedule::class);
        require base_path('routes/console.php');

        $events = collect(app(Schedule::class)->events())
            ->filter(fn (Event $event) => str_ends_with($event->command, "artisan' {$command}") || str_ends_with($event->command, "artisan {$command}"));

        $this->assertCount(1, $events, "Expected exactly one schedule entry for {$command}.");

        return $events->first();
    }

    private function isDueAt(string $command, string $datetime): bool
    {
        $event = $this->event($command, $datetime);

        return $event->isDue($this->app) && $event->filtersPass($this->app);
    }

    public function test_data_2_universe_and_calendar_sync_weekly_on_sunday_0600_wib(): void
    {
        foreach (['universe:sync', 'calendar:sync'] as $command) {
            $event = $this->event($command);

            $this->assertSame('Asia/Jakarta', $event->timezone);
            $this->assertTrue($event->withoutOverlapping);
            $this->assertTrue($this->isDueAt($command, '2026-12-20 06:00:00'), "{$command} due Sunday 06:00");
            $this->assertFalse($this->isDueAt($command, '2026-12-20 07:00:00'));
            $this->assertFalse($this->isDueAt($command, '2026-12-21 06:00:00'));
        }
    }

    public function test_data_6_quotes_sync_every_15_minutes_from_0900_to_1615_wib_on_trading_days(): void
    {
        $this->assertTrue($this->event('quotes:sync')->withoutOverlapping);
        $this->assertTrue($this->isDueAt('quotes:sync', '2026-12-15 09:00:00'));
        $this->assertTrue($this->isDueAt('quotes:sync', '2026-12-15 12:15:00'));
        $this->assertTrue($this->isDueAt('quotes:sync', '2026-12-15 16:15:00'));
        $this->assertFalse($this->isDueAt('quotes:sync', '2026-12-15 08:45:00'));
        $this->assertFalse($this->isDueAt('quotes:sync', '2026-12-15 16:30:00'));
        $this->assertFalse($this->isDueAt('quotes:sync', '2026-12-15 09:10:00'));
        $this->assertFalse($this->isDueAt('quotes:sync', '2026-12-19 10:00:00'), 'Saturday');
    }

    public function test_data_6_quotes_sync_is_skipped_on_a_holiday(): void
    {
        TradingDay::factory()->create(['date' => '2026-12-25']);

        $this->assertTrue($this->isDueAt('quotes:sync', '2026-12-24 10:00:00'));
        $this->assertFalse($this->isDueAt('quotes:sync', '2026-12-25 10:00:00'));

        $event = $this->event('quotes:sync', '2026-12-25 10:00:00');
        $this->assertTrue($event->isDue($this->app), 'time and weekday match');
        $this->assertFalse($event->filtersPass($this->app), 'but the Trading Day filter rejects it');
    }

    public function test_data_7_daily_sync_runs_at_1630_wib_on_trading_days(): void
    {
        $this->assertTrue($this->event('prices:sync-daily')->withoutOverlapping);
        $this->assertTrue($this->isDueAt('prices:sync-daily', '2026-12-15 16:30:00'));
        $this->assertFalse($this->isDueAt('prices:sync-daily', '2026-12-15 16:31:00'));
        $this->assertFalse($this->isDueAt('prices:sync-daily', '2026-12-19 16:30:00'), 'Saturday');

        TradingDay::factory()->create(['date' => '2026-12-25']);
        $this->assertFalse($this->isDueAt('prices:sync-daily', '2026-12-25 16:30:00'));
    }

    public function test_data_8_fundamentals_sync_runs_at_1900_wib_on_trading_days(): void
    {
        $event = $this->event('fundamentals:sync');
        $this->assertTrue($event->withoutOverlapping);
        $this->assertSame('Asia/Jakarta', $event->timezone);
        $this->assertTrue($this->isDueAt('fundamentals:sync', '2026-12-15 19:00:00'));
        $this->assertFalse($this->isDueAt('fundamentals:sync', '2026-12-15 19:01:00'));
        $this->assertFalse($this->isDueAt('fundamentals:sync', '2026-12-15 18:00:00'));
        $this->assertFalse($this->isDueAt('fundamentals:sync', '2026-12-19 19:00:00'), 'Saturday');

        TradingDay::factory()->create(['date' => '2026-12-25']);
        $this->assertFalse($this->isDueAt('fundamentals:sync', '2026-12-25 19:00:00'));
    }

    public function test_data_13_the_old_stocks_sync_is_no_longer_scheduled_or_registered(): void
    {
        $this->event('quotes:sync');
        $commands = collect(app(Schedule::class)->events())->pluck('command')->implode("\n");

        $this->assertStringNotContainsString('stocks:sync', $commands);
        $this->assertArrayNotHasKey('stocks:sync', Artisan::all());
    }

    public function test_data_14_composer_run_dev_also_runs_the_scheduler(): void
    {
        $command = collect(DevCommands::commands())->firstWhere('name', 'schedule');

        $this->assertNotNull($command);
        $this->assertSame('php artisan schedule:work', $command['command']);
    }
}
