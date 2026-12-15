<?php

namespace Tests\Feature;

use App\Enums\AlertType;
use App\Livewire\NotificationBell;
use App\Models\Alert;
use App\Models\Stock;
use App\Models\User;
use App\Notifications\AlertTriggered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NotificationBellTest extends TestCase
{
    use RefreshDatabase;

    private function notify(User $user, int $times = 1): void
    {
        $stock = Stock::factory()->create(['ticker' => 'BBCA']);

        for ($i = 0; $i < $times; $i++) {
            $alert = Alert::factory()->ofType(AlertType::PriceAbove, 10000)->create(['user_id' => $user->id, 'stock_id' => $stock->id]);
            $user->notify(new AlertTriggered($alert, 10100));
        }
    }

    /** NAV-3 */
    public function test_the_bell_is_in_the_top_bar_and_polls(): void
    {
        $this->withoutVite();

        $this->actingAs(User::factory()->create())->get(route('home'))
            ->assertSee('data-alert-bell', false)->assertSee('wire:poll.60s', false)->assertSee(route('alerts'), false);
    }

    /** ALT-3 */
    public function test_the_bell_shows_the_unread_count(): void
    {
        $user = User::factory()->create();
        $this->notify($user, 3);

        Livewire::actingAs($user)->test(NotificationBell::class)
            ->assertSeeHtml('data-unread-count')->assertSee('3')->assertSee('BBCA')->assertSee('rose above Rp 10,000');
    }

    /** ALT-3 */
    public function test_the_bell_hides_the_count_when_everything_is_read(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(NotificationBell::class)
            ->assertDontSeeHtml('data-unread-count')->assertSee('No notifications yet.');
    }

    /** ALT-3 */
    public function test_the_dropdown_lists_only_the_latest_twenty_and_mark_all_read_clears_the_count(): void
    {
        $user = User::factory()->create();
        $this->notify($user, 22);

        $component = Livewire::actingAs($user)->test(NotificationBell::class);
        $this->assertSame(NotificationBell::LATEST, substr_count($component->html(), 'wire:key="bell-'));

        $component->call('markAllRead')->assertDontSeeHtml('data-unread-count');
        $this->assertSame(0, $user->unreadNotifications()->count());
    }

    public function test_the_bell_counts_only_the_signed_in_users_notifications(): void
    {
        $this->notify(User::factory()->create(), 4);
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(NotificationBell::class)->assertDontSeeHtml('data-unread-count');
    }
}
