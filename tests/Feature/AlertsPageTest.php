<?php

namespace Tests\Feature;

use App\Enums\AlertStatus;
use App\Enums\AlertType;
use App\Livewire\Alerts;
use App\Models\Alert;
use App\Models\NewsItem;
use App\Models\Stock;
use App\Models\User;
use App\Notifications\AlertTriggered;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AlertsPageTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Stock $bbca;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo(CarbonImmutable::parse('2026-12-15 16:45:00', 'Asia/Jakarta'));
        $this->user = User::factory()->create();
        $this->bbca = Stock::factory()->create(['ticker' => 'BBCA', 'name' => 'Bank Central Asia']);
    }

    private function notify(User $user, AlertType $type, float $threshold, ?float $observed): string
    {
        $alert = Alert::factory()->ofType($type, $threshold)->create(['user_id' => $user->id, 'stock_id' => $this->bbca->id]);
        $user->notify(new AlertTriggered($alert, $observed));

        return $user->notifications()->latest()->first()->id;
    }

    /** ALT-5 */
    public function test_guests_are_redirected_and_users_see_the_page(): void
    {
        $this->get('/alerts')->assertRedirect('/login');
        $this->actingAs($this->user)->get(route('alerts'))->assertOk()->assertSee('data-empty-alerts', false);
    }

    /** ALT-5 */
    public function test_the_list_shows_status_and_last_fired_time_of_own_alerts_only(): void
    {
        Alert::factory()->ofType(AlertType::PriceAbove, 10000)->status(AlertStatus::Triggered)->create([
            'user_id' => $this->user->id, 'stock_id' => $this->bbca->id, 'last_triggered_at' => now()->subHour(),
        ]);
        $tlkm = Stock::factory()->create(['ticker' => 'TLKM']);
        Alert::factory()->create(['stock_id' => $tlkm->id]);

        $this->actingAs($this->user)->get(route('alerts'))
            ->assertSee('Triggered')->assertSee('Price above')->assertSee('Rp 10,000')->assertSee('15:45 WIB')
            ->assertDontSee('TLKM');
    }

    /** ALT-1 */
    public function test_a_user_creates_an_alert_with_a_ticker_search(): void
    {
        Livewire::actingAs($this->user)->test(Alerts::class)
            ->call('startCreate')
            ->set('stockQuery', 'bbc')
            ->call('pickStock', $this->bbca->id)
            ->set('form.type', 'daily_move')
            ->assertSee('Price change in percent')
            ->set('form.threshold', '5')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('formOpen', false);

        $alert = $this->user->alerts()->firstOrFail();
        $this->assertSame(AlertType::DailyMove, $alert->type);
        $this->assertSame(AlertStatus::Armed, $alert->status);
        $this->assertSame($this->bbca->id, $alert->stock_id);
    }

    /** ALT-1 */
    public function test_thresholds_are_validated_per_type_and_news_needs_none(): void
    {
        $component = Livewire::actingAs($this->user)->test(Alerts::class)
            ->call('startCreate')
            ->call('pickStock', $this->bbca->id)
            ->set('form.type', 'ex_dividend_soon')
            ->set('form.threshold', '120')
            ->call('save')
            ->assertHasErrors('form.threshold');

        $component->set('form.type', 'news')->set('form.threshold', '')->call('save')->assertHasNoErrors();

        $this->assertNull($this->user->alerts()->firstOrFail()->threshold);
    }

    /** ALT-1 */
    public function test_an_alert_needs_a_stock(): void
    {
        Livewire::actingAs($this->user)->test(Alerts::class)
            ->call('startCreate')->set('form.threshold', '100')->call('save')
            ->assertHasErrors('form.stock_id');
    }

    /** ALT-1 */
    public function test_the_ticker_query_string_preselects_the_stock(): void
    {
        $this->actingAs($this->user)->get('/alerts?ticker=bbca')
            ->assertOk()->assertSee('data-alert-form', false);

        Livewire::withQueryParams(['ticker' => 'BBCA'])->actingAs($this->user)->test(Alerts::class)
            ->assertSet('stockId', $this->bbca->id)->assertSet('formOpen', true);

        Livewire::withQueryParams(['ticker' => 'NOPE'])->actingAs($this->user)->test(Alerts::class)
            ->assertSet('stockId', null)->assertSet('formOpen', false);
    }

    /** ALT-4 */
    public function test_edit_rearms_and_disarm_and_rearm_buttons_work(): void
    {
        $alert = Alert::factory()->ofType(AlertType::PriceBelow, 8000)->status(AlertStatus::Triggered)->create(['user_id' => $this->user->id, 'stock_id' => $this->bbca->id]);

        Livewire::actingAs($this->user)->test(Alerts::class)
            ->call('rearm', $alert->id)
            ->call('disarm', $alert->id);
        $this->assertSame(AlertStatus::Disarmed, $alert->fresh()->status);

        Livewire::actingAs($this->user)->test(Alerts::class)
            ->call('edit', $alert->id)
            ->assertSet('form.threshold', '8000')
            ->set('form.threshold', '7500')
            ->call('save')
            ->assertHasNoErrors();

        $alert->refresh();
        $this->assertSame(AlertStatus::Armed, $alert->status);
        $this->assertSame('7500.0000', (string) $alert->threshold);

        Livewire::actingAs($this->user)->test(Alerts::class)->call('delete', $alert->id);
        $this->assertModelMissing($alert);
    }

    public function test_another_users_alerts_cannot_be_changed(): void
    {
        $theirs = Alert::factory()->create(['user_id' => User::factory()->create()->id, 'stock_id' => $this->bbca->id]);

        foreach (['edit', 'rearm', 'disarm', 'delete'] as $method) {
            Livewire::actingAs($this->user)->test(Alerts::class)->call($method, $theirs->id)->assertNotFound();
        }

        $this->assertSame(AlertStatus::Armed, $theirs->fresh()->status);
    }

    /** ALT-3 */
    public function test_history_renders_every_type_in_english_and_indonesian(): void
    {
        $this->notify($this->user, AlertType::PriceAbove, 10000, 10050);
        $this->notify($this->user, AlertType::DailyMove, 5, 5.4);
        $this->notify($this->user, AlertType::VolumeSpike, 2, 2.5);
        $this->notify($this->user, AlertType::ExDividendSoon, 3, 2);

        $this->actingAs($this->user)->get(route('alerts'))
            ->assertSee('rose above Rp 10,000 (last price Rp 10,050).')
            ->assertSee('moved +5.40% today')
            ->assertSee('2.50×')
            ->assertSee('goes ex-dividend in 2 days.');

        $this->actingAs(User::factory()->create(['locale' => 'id']));
        $this->user->update(['locale' => 'id']);

        $this->actingAs($this->user)->get(route('alerts'))
            ->assertSee('naik di atas Rp 10.000 (harga terakhir Rp 10.050).')
            ->assertSee('ex-dividen dalam 2 hari.');
    }

    /** ALT-3 */
    public function test_news_notifications_show_the_headline_and_link(): void
    {
        $alert = Alert::factory()->ofType(AlertType::News)->create(['user_id' => $this->user->id, 'stock_id' => $this->bbca->id]);
        $news = NewsItem::factory()->create(['headline' => 'BBCA announces a buyback', 'url' => 'https://example.com/a']);
        $this->user->notify(new AlertTriggered($alert, null, $news));

        $this->actingAs($this->user)->get(route('alerts'))
            ->assertSee('in the news: BBCA announces a buyback')->assertSee('https://example.com/a', false);
    }

    /** ALT-3 */
    public function test_mark_read_and_mark_all_read_only_touch_own_notifications(): void
    {
        $first = $this->notify($this->user, AlertType::PriceAbove, 10000, 10050);
        $this->notify($this->user, AlertType::PriceBelow, 9000, 8900);
        $other = User::factory()->create();
        $theirs = $this->notify($other, AlertType::PriceAbove, 10000, 10050);

        Livewire::actingAs($this->user)->test(Alerts::class)
            ->assertSee('2 unread')
            ->call('markRead', $first)
            ->assertSee('1 unread')
            ->call('markRead', $theirs)->assertNotFound();

        Livewire::actingAs($this->user)->test(Alerts::class)->call('markAllRead')->assertSee('0 unread');

        $this->assertSame(0, $this->user->unreadNotifications()->count());
        $this->assertSame(1, $other->unreadNotifications()->count());
    }

    public function test_history_never_shows_another_users_notifications(): void
    {
        $this->notify(User::factory()->create(), AlertType::PriceAbove, 12345, 12400);

        $this->actingAs($this->user)->get(route('alerts'))->assertDontSee('12,345')->assertSee('No notifications yet.');
    }
}
