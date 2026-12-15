<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Invite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InviteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_auth_3_invite_command_creates_hashed_invite_and_prints_url(): void
    {
        $this->artisan('users:invite', ['email' => 'New@Example.com', '--role' => 'admin'])->assertSuccessful();

        $invite = Invite::firstOrFail();
        $this->assertSame('new@example.com', $invite->email);
        $this->assertSame(UserRole::Admin, $invite->role);
        $this->assertTrue($invite->expires_at->between(now()->addDays(6), now()->addDays(7)->addMinute()));
        $this->assertNull($invite->accepted_at);
        $this->assertSame(64, strlen($invite->token_hash));
    }

    public function test_auth_3_invite_command_url_works_and_raw_token_is_not_stored(): void
    {
        $this->artisan('users:invite', ['email' => 'new@example.com'])
            ->expectsOutputToContain(url('/invites/'))
            ->assertSuccessful();

        $invite = Invite::firstOrFail();
        $this->get('/invites/'.$invite->token_hash)->assertStatus(410);
    }

    public function test_auth_3_invite_command_rejects_existing_account(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->artisan('users:invite', ['email' => 'taken@example.com'])->assertFailed();

        $this->assertDatabaseCount('invites', 0);
    }

    public function test_auth_3_invite_command_rejects_unknown_role(): void
    {
        $this->artisan('users:invite', ['email' => 'a@example.com', '--role' => 'owner'])->assertFailed();
    }

    public function test_auth_4_valid_token_shows_form(): void
    {
        Invite::factory()->withToken('tok123')->create(['email' => 'new@example.com']);

        $this->get('/invites/tok123')->assertOk()->assertSee('new@example.com');
    }

    public function test_auth_4_accepting_creates_user_with_invite_role_and_logs_in(): void
    {
        Invite::factory()->withToken('tok123')->create(['email' => 'new@example.com', 'role' => UserRole::Admin]);

        $this->post('/invites/tok123', [
            'name' => 'New Person',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('home'));

        $user = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertSame('New Person', $user->name);
        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertTrue(password_verify('password123', $user->password));
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull(Invite::first()->accepted_at);
    }

    public function test_auth_4_used_token_is_rejected(): void
    {
        Invite::factory()->withToken('tok123')->accepted()->create();

        $this->get('/invites/tok123')->assertStatus(410)->assertSee(__('auth.invite.invalid_heading'));
        $this->post('/invites/tok123', ['name' => 'X', 'password' => 'password123', 'password_confirmation' => 'password123'])
            ->assertStatus(410);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_auth_4_expired_token_is_rejected(): void
    {
        Invite::factory()->withToken('tok123')->expired()->create();

        $this->get('/invites/tok123')->assertStatus(410)->assertSee(__('auth.invite.invalid_heading'));
    }

    public function test_auth_4_unknown_token_is_rejected(): void
    {
        $this->get('/invites/nope')->assertStatus(410)->assertSee(__('auth.invite.invalid_heading'));
    }

    public function test_auth_4_token_cannot_be_reused(): void
    {
        Invite::factory()->withToken('tok123')->create(['email' => 'new@example.com']);
        $payload = ['name' => 'N', 'password' => 'password123', 'password_confirmation' => 'password123'];

        $this->post('/invites/tok123', $payload)->assertRedirect(route('home'));
        auth()->logout();

        $this->post('/invites/tok123', $payload)->assertStatus(410);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_auth_4_password_rules_apply(): void
    {
        Invite::factory()->withToken('tok123')->create();

        $this->post('/invites/tok123', ['name' => 'N', 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertSessionHasErrors('password');
        $this->post('/invites/tok123', ['name' => 'N', 'password' => 'password123', 'password_confirmation' => 'different1'])
            ->assertSessionHasErrors('password');
        $this->post('/invites/tok123', ['name' => '', 'password' => 'password123', 'password_confirmation' => 'password123'])
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_auth_4_logged_in_users_cannot_open_invites(): void
    {
        Invite::factory()->withToken('tok123')->create();

        $this->actingAs(User::factory()->create())->get('/invites/tok123')->assertRedirect();
    }

    public function test_auth_5_create_admin_with_options(): void
    {
        $this->artisan('users:create-admin', [
            '--name' => 'Boss', '--email' => 'boss@example.com', '--password' => 'password123',
        ])->assertSuccessful();

        $user = User::where('email', 'boss@example.com')->firstOrFail();
        $this->assertTrue($user->isAdmin());
        $this->assertTrue(password_verify('password123', $user->password));
    }

    public function test_auth_5_create_admin_interactive(): void
    {
        $this->artisan('users:create-admin')
            ->expectsQuestion('Name', 'Boss')
            ->expectsQuestion('Email', 'boss@example.com')
            ->expectsQuestion('Password', 'password123')
            ->expectsQuestion('Confirm password', 'password123')
            ->assertSuccessful();

        $this->assertTrue(User::where('email', 'boss@example.com')->firstOrFail()->isAdmin());
    }

    public function test_auth_5_create_admin_validates_input(): void
    {
        User::factory()->create(['email' => 'boss@example.com']);

        $this->artisan('users:create-admin', ['--name' => 'B', '--email' => 'boss@example.com', '--password' => 'password123'])
            ->assertFailed();
        $this->artisan('users:create-admin', ['--name' => 'B', '--email' => 'new@example.com', '--password' => 'short'])
            ->assertFailed();

        $this->assertDatabaseCount('users', 1);
    }
}
