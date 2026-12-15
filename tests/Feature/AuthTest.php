<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    /** AUTH-1 */
    public function test_auth_1_user_can_log_in(): void
    {
        $user = User::factory()->create(['password' => 'password123']);

        $this->post('/login', ['email' => $user->email, 'password' => 'password123'])
            ->assertRedirect('/watchlist');

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        $user = User::factory()->create(['password' => 'password123']);

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_auth_2_register_route_is_gone(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Jane', 'email' => 'jane@example.com',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertNotFound();

        $this->assertDatabaseMissing('users', ['email' => 'jane@example.com']);
    }

    public function test_auth_6_deactivated_user_cannot_log_in(): void
    {
        $user = User::factory()->deactivated()->create(['password' => 'password123']);

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'password123'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_auth_6_deactivated_user_is_logged_out_on_next_request(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/watchlist')->assertOk();

        $user->update(['deactivated_at' => now()]);

        $this->get('/watchlist')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_auth_6_reactivated_user_can_log_in_again(): void
    {
        $user = User::factory()->deactivated()->create(['password' => 'password123']);
        $user->update(['deactivated_at' => null]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password123'])->assertRedirect('/watchlist');
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_log_out(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout');

        $this->assertGuest();
    }

    /** AUTH-7 */
    public function test_auth_7_password_reset_link_can_be_requested_and_used(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $this->get('/reset-password/'.$notification->token.'?email='.$user->email)->assertOk();

            $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'newpassword123',
                'password_confirmation' => 'newpassword123',
            ])->assertRedirect('/login');

            return true;
        });

        $this->assertTrue(password_verify('newpassword123', $user->fresh()->password));
    }

    public function test_auth_pages_render(): void
    {
        $this->get('/login')->assertOk()->assertSee('Welcome back');
        $this->get('/forgot-password')->assertOk()->assertSee('Forgot your password?');
    }
}
