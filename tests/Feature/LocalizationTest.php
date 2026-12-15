<?php

namespace Tests\Feature;

use App\Http\Middleware\SetLocale;
use App\Livewire\Settings;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Livewire\Livewire;
use Livewire\Mechanisms\PersistentMiddleware\PersistentMiddleware;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    /** I18N-1 */
    public function test_i18n_1_english_is_the_default(): void
    {
        $this->assertSame('en', config('app.locale'));

        $this->actingAs(User::factory()->create())->get(route('home'))
            ->assertSee('Overview')
            ->assertSee('For research purposes only. Not investment advice.');
    }

    /** I18N-1, I18N-2 */
    public function test_i18n_1_an_indonesian_user_sees_indonesian_strings(): void
    {
        $this->actingAs(User::factory()->create(['locale' => 'id']))->get(route('home'))
            ->assertSee('Ikhtisar')
            ->assertSee('Daftar Pantau')
            ->assertSee('Hanya untuk keperluan riset. Bukan nasihat investasi.')
            ->assertDontSee('For research purposes only');
    }

    /** I18N-3 */
    public function test_i18n_3_numbers_and_dates_change_with_the_language(): void
    {
        $this->travelTo('2026-12-20 10:00:00');
        $stock = Stock::factory()->create([
            'ticker' => 'BBCA', 'price' => 9875, 'market_cap' => 1_234_500_000_000_000, 'data_date' => '2026-12-15',
            'as_of' => '2026-12-15 07:15:00',
        ]);

        $this->actingAs(User::factory()->create(['locale' => 'en']))->get(route('stocks.show', $stock))
            ->assertSee('Rp 9,875')
            ->assertSee('Rp 1,234.5T')
            ->assertSee('15 Dec 2026');

        $this->actingAs(User::factory()->create(['locale' => 'id']))->get(route('stocks.show', $stock))
            ->assertSee('Rp 9.875')
            ->assertSee('Rp 1.234,5 T')
            ->assertSee('15 Des 2026');
    }

    /** I18N-2 */
    public function test_i18n_2_sidebar_switcher_saves_the_language_on_the_user(): void
    {
        $user = User::factory()->create(['locale' => 'en']);

        $this->actingAs($user)->from(route('screener'))->post(route('locale.update'), ['locale' => 'id'])
            ->assertRedirect(route('screener'));

        $this->assertSame('id', $user->fresh()->locale);
        $this->actingAs($user->fresh())->get(route('screener'))->assertSee('Penyaring Saham');
    }

    /** I18N-2 */
    public function test_i18n_2_switcher_rejects_unsupported_languages_and_guests(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('locale.update'), ['locale' => 'fr'])->assertSessionHasErrors('locale');
        $this->assertSame('en', $user->fresh()->locale);

        auth()->logout();
        $this->post(route('locale.update'), ['locale' => 'id'])->assertRedirect(route('login'));
    }

    /** I18N-2 */
    public function test_i18n_2_settings_and_sidebar_share_the_same_storage(): void
    {
        $user = User::factory()->create(['locale' => 'en']);

        Livewire::actingAs($user)->test(Settings::class)->set('locale', 'id')->call('updateLocale')->assertRedirect(route('settings'));

        $this->assertSame('id', $user->fresh()->locale);
        $this->actingAs($user->fresh())->get(route('settings'))
            ->assertSee('Pengaturan')
            ->assertSee('data-locale="id"', false);
    }

    /** I18N-1 */
    public function test_i18n_1_livewire_update_requests_apply_the_locale_too(): void
    {
        $persistent = app(PersistentMiddleware::class);
        $property = new \ReflectionProperty($persistent, 'persistentMiddleware');
        $registered = $property->getValue($persistent);

        $this->assertContains(SetLocale::class, $registered);
    }

    /** I18N-1 */
    public function test_i18n_1_set_locale_middleware_falls_back_to_the_default(): void
    {
        $request = Request::create('/');
        $request->setUserResolver(fn () => User::factory()->make(['locale' => 'xx']));

        (new SetLocale)->handle($request, fn () => response('ok'));

        $this->assertSame('en', app()->getLocale());

        $request->setUserResolver(fn () => User::factory()->make(['locale' => 'id']));
        (new SetLocale)->handle($request, fn () => response('ok'));

        $this->assertSame('id', app()->getLocale());
    }

    /** I18N-1 */
    public function test_i18n_1_validation_messages_are_translated(): void
    {
        app()->setLocale('id');

        $message = validator(['email' => ''], ['email' => 'required'], [], ['email' => 'email'])->errors()->first('email');

        $this->assertSame('Isian email wajib diisi.', $message);
    }
}
