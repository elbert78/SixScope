<?php

namespace Tests\Feature;

use App\Livewire\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_profile_requires_auth(): void
    {
        $this->get('/profile')->assertRedirect('/login');
    }

    public function test_profile_shows_user_details(): void
    {
        $user = User::factory()->create(['name' => 'Jane Doe', 'email' => 'jane@example.com']);

        $this->actingAs($user)->get('/profile')->assertOk()->assertSee('jane@example.com', false);
    }

    public function test_user_can_update_profile(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Profile::class)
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

        Livewire::actingAs($user)->test(Profile::class)
            ->set('email', 'taken@example.com')
            ->call('updateProfile')
            ->assertHasErrors('email');
    }

    public function test_user_can_change_password(): void
    {
        $user = User::factory()->create(['password' => 'oldpassword1']);

        Livewire::actingAs($user)->test(Profile::class)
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

        Livewire::actingAs($user)->test(Profile::class)
            ->set('current_password', 'wrong')
            ->set('password', 'short')
            ->set('password_confirmation', 'nope')
            ->call('updatePassword')
            ->assertHasErrors(['current_password', 'password']);
    }
}
