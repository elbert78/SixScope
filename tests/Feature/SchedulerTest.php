<?php

namespace Tests\Feature;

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

    public function test_only_the_news_sync_is_scheduled(): void
    {
        $event = $this->event('news:sync');
        $this->assertTrue($event->withoutOverlapping);

        $commands = collect(app(Schedule::class)->events())->pluck('command')->implode("\n");

        foreach (['quotes:sync', 'universe:sync', 'stocks:sync', 'calendar:sync', 'prices:sync-daily', 'fundamentals:sync'] as $removed) {
            $this->assertStringNotContainsString($removed, $commands);
            $this->assertArrayNotHasKey($removed, Artisan::all());
        }

        $this->assertCount(1, app(Schedule::class)->events());
    }

    public function test_news_sync_runs_every_fifteen_minutes(): void
    {
        $this->assertTrue($this->isDueAt('news:sync', '2026-12-15 10:15:00'));
        $this->assertFalse($this->isDueAt('news:sync', '2026-12-15 10:16:00'));
    }

    public function test_data_14_composer_run_dev_also_runs_the_scheduler(): void
    {
        $command = collect(DevCommands::commands())->firstWhere('name', 'schedule');

        $this->assertNotNull($command);
        $this->assertSame('php artisan schedule:work', $command['command']);
    }
}
