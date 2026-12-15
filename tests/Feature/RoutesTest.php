<?php

namespace Tests\Feature;

use App\Models\Stock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_pages_return_ok(): void
    {
        foreach (['/login', '/forgot-password'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_guests_can_try_the_sample_screener_without_access_to_the_overview(): void
    {
        Stock::factory()->create(['ticker' => 'TEST', 'as_of' => '2026-12-15 07:15:00']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Sample data')
            ->assertSee(route('login'))
            ->assertDontSee('14:15 WIB')
            ->assertDontSeeHtml('data-card=');
    }

    public function test_auth_1_app_pages_require_login(): void
    {
        Stock::factory()->create(['ticker' => 'BBCA']);

        foreach (['/screener', '/compare', '/stocks/BBCA', '/watchlist', '/settings', '/admin/users'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_auth_9_compare_requires_login(): void
    {
        $this->get(route('compare'))->assertRedirect('/login');
    }

    public function test_authenticated_pages_return_ok(): void
    {
        Stock::factory()->create(['ticker' => 'BBCA']);
        $this->actingAs(User::factory()->create());

        foreach (['/', '/screener', '/compare', '/stocks/BBCA', '/watchlist', '/settings'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_unknown_ticker_is_404(): void
    {
        $this->actingAs(User::factory()->create())->get('/stocks/NOPE')->assertNotFound();
    }

    public function test_login_honours_intended_url(): void
    {
        $user = User::factory()->create();

        $this->get('/settings');
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/settings');
    }

    /** NAV-5 */
    public function test_nav_5_layout_shows_disclaimer_and_latest_as_of_time(): void
    {
        Stock::factory()->create(['as_of' => '2026-12-15 07:15:00']);
        Stock::factory()->create(['as_of' => '2026-12-14 07:15:00']);

        $this->actingAs(User::factory()->create())->get('/')
            ->assertSee('For research purposes only. Not investment advice.')
            ->assertSee('14:15 WIB')
            ->assertSee('delayed');
    }
}
