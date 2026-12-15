<?php

namespace Tests\Feature;

use App\Livewire\Settings;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_settings_requires_auth(): void
    {
        $this->get('/settings')->assertRedirect('/login');
    }

    public function test_settings_shows_user_details(): void
    {
        $user = User::factory()->create(['name' => 'Jane Doe', 'email' => 'jane@example.com']);

        $this->actingAs($user)->get('/settings')->assertOk()->assertSee('jane@example.com', false);
    }

    public function test_user_can_update_profile(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Settings::class)
            ->set('name', 'New Name')
            ->set('email', 'new@example.com')
            ->call('updateProfile')
            ->assertHasNoErrors()
            ->assertSee('Profile updated.');

        $this->assertSame('New Name', $user->fresh()->name);
        $this->assertSame('new@example.com', $user->fresh()->email);
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Settings::class)
            ->set('email', 'taken@example.com')
            ->call('updateProfile')
            ->assertHasErrors('email');
    }

    public function test_user_can_change_password(): void
    {
        $user = User::factory()->create(['password' => 'oldpassword1']);

        Livewire::actingAs($user)->test(Settings::class)
            ->set('current_password', 'oldpassword1')
            ->set('password', 'newpassword1')
            ->set('password_confirmation', 'newpassword1')
            ->call('updatePassword')
            ->assertHasNoErrors()
            ->assertSee('Password updated.');

        $this->assertTrue(password_verify('newpassword1', $user->fresh()->password));
    }

    public function test_password_change_validates_input(): void
    {
        $user = User::factory()->create(['password' => 'oldpassword1']);

        Livewire::actingAs($user)->test(Settings::class)
            ->set('current_password', 'wrong')
            ->set('password', 'short')
            ->set('password_confirmation', 'nope')
            ->call('updatePassword')
            ->assertHasErrors(['current_password', 'password']);
    }

    public function test_set_1_user_can_change_language(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Settings::class)
            ->set('locale', 'id')
            ->call('updateLocale')
            ->assertHasNoErrors();

        $this->assertSame('id', $user->fresh()->locale);
    }

    public function test_set_1_language_must_be_supported(): void
    {
        Livewire::actingAs(User::factory()->create())->test(Settings::class)
            ->set('locale', 'fr')
            ->call('updateLocale')
            ->assertHasErrors('locale');
    }

    public function test_auth_8_two_factor_section_is_admin_only(): void
    {
        $this->actingAs(User::factory()->create())->get('/settings')
            ->assertOk()->assertDontSee(__('settings.two_factor.title'));

        $this->actingAs(User::factory()->admin()->create())->get('/settings')
            ->assertOk()->assertSee(__('settings.two_factor.title'));
    }

    public function test_auth_8_member_cannot_enable_two_factor(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Settings::class)
            ->call('enableTwoFactor')
            ->assertForbidden();

        $this->assertNull($user->fresh()->two_factor_secret);
    }

    public function test_auth_8_admin_can_enable_confirm_and_disable_two_factor(): void
    {
        $admin = User::factory()->admin()->create();

        $component = Livewire::actingAs($admin)->test(Settings::class)
            ->call('enableTwoFactor')
            ->assertSee('<svg', false);

        $admin->refresh();
        $this->assertNotNull($admin->two_factor_secret);
        $this->assertNull($admin->two_factor_confirmed_at);

        $secret = decrypt($admin->two_factor_secret);
        $component->set('twoFactorCode', (new Google2FA)->getCurrentOtp($secret))
            ->call('confirmTwoFactor')
            ->assertHasNoErrors()
            ->assertSee(__('settings.two_factor.recovery_codes'));

        $this->assertNotNull($admin->fresh()->two_factor_confirmed_at);

        $component->call('disableTwoFactor');
        $this->assertNull($admin->fresh()->two_factor_secret);
    }

    public function test_auth_8_wrong_confirmation_code_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)->test(Settings::class)
            ->call('enableTwoFactor')
            ->set('twoFactorCode', '000000')
            ->call('confirmTwoFactor')
            ->assertHasErrors('code');

        $this->assertNull($admin->fresh()->two_factor_confirmed_at);
    }

    public function test_auth_8_admin_with_two_factor_is_challenged_at_login(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'password123']);
        Livewire::actingAs($admin)->test(Settings::class)->call('enableTwoFactor');
        $admin->refresh();
        app(ConfirmTwoFactorAuthentication::class)($admin, (new Google2FA)->getCurrentOtp(decrypt($admin->two_factor_secret)));
        auth()->logout();

        $this->post('/login', ['email' => $admin->email, 'password' => 'password123'])
            ->assertRedirect('/two-factor-challenge');
        $this->assertGuest();
        $this->get('/two-factor-challenge')->assertOk()->assertSee(__('auth.two_factor.heading'));
    }
}
