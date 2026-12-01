<?php

namespace Tests\Feature;

use App\Models\Stock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_return_ok(): void
    {
        Stock::factory()->create(['ticker' => 'BBCA']);

        foreach (['/', '/screener', '/compare', '/stocks/BBCA', '/login', '/register', '/forgot-password'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_unknown_ticker_is_404(): void
    {
        $this->get('/stocks/NOPE')->assertNotFound();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/watchlist')->assertRedirect('/login');
        $this->get('/profile')->assertRedirect('/login');
    }

    public function test_authenticated_pages_return_ok(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/watchlist')->assertOk();
        $this->get('/profile')->assertOk();
    }

    public function test_login_honours_intended_url(): void
    {
        $user = User::factory()->create();

        $this->get('/profile');
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/profile');
    }

    public function test_registration_enforces_min_password_length(): void
    {
        $this->post('/register', ['name' => 'A', 'email' => 'a@example.com', 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertSessionHasErrors('password');

        $this->post('/register', ['name' => 'A', 'email' => 'a@example.com', 'password' => 'longenough', 'password_confirmation' => 'longenough'])
            ->assertRedirect('/watchlist');
        $this->assertAuthenticated();
    }

    public function test_layout_shows_disclaimer_and_data_date(): void
    {
        Stock::factory()->create(['data_date' => '2026-11-30']);

        $this->get('/')
            ->assertSee('For research purposes only. Not investment advice.')
            ->assertSee('Data as of 30 Nov 2026');
    }
}
