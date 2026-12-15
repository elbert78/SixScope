<?php

namespace Tests\Feature;

use App\Livewire\Home;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use RefreshDatabase;

    /** NAV-1 */
    public function test_nav_1_sidebar_shows_built_items_in_groups(): void
    {
        $this->actingAs(User::factory()->create())->get(route('home'))
            ->assertOk()
            ->assertSee('data-sidebar', false)
            ->assertSee('data-nav="overview"', false)
            ->assertSee('data-nav="screener"', false)
            ->assertSee('data-nav="compare"', false)
            ->assertSee('data-nav="watchlist"', false)
            ->assertSee('data-nav="settings"', false)
            ->assertSee('Overview')
            ->assertSee('Main')
            ->assertSee('Mine')
            ->assertSee('data-language-switcher', false)
            ->assertSee('SixScope');
    }

    /** NAV-1 */
    public function test_nav_1_items_for_unbuilt_features_are_hidden(): void
    {
        $this->actingAs(User::factory()->create())->get(route('home'))
            ->assertDontSee('data-nav="markets"', false)
            ->assertDontSee('data-nav="portfolio"', false)
            ->assertDontSee('data-nav="alerts"', false)
            ->assertDontSee('data-nav="news"', false)
            ->assertDontSee('data-nav="calendar"', false)
            ->assertDontSee('data-alert-bell', false);
    }

    /** NAV-1, NAV-3 */
    public function test_nav_1_an_item_appears_as_soon_as_its_route_exists(): void
    {
        Route::middleware(['web', 'auth'])->get('/markets', fn () => 'markets')->name('markets');
        Route::middleware(['web', 'auth'])->get('/alerts', fn () => 'alerts')->name('alerts');
        app('router')->getRoutes()->refreshNameLookups();

        $this->actingAs(User::factory()->create())->get(route('home'))
            ->assertSee('data-nav="markets"', false)
            ->assertSee('data-nav="alerts"', false)
            ->assertSee('data-alert-bell', false)
            ->assertDontSee('data-nav="news"', false);
    }

    /** NAV-1 */
    public function test_nav_1_admin_link_is_for_admins_only(): void
    {
        $this->actingAs(User::factory()->create())->get(route('home'))
            ->assertDontSee('data-nav="admin"', false)
            ->assertDontSee(route('admin.users'), false);

        $this->actingAs(User::factory()->admin()->create())->get(route('home'))
            ->assertSee('data-nav="admin"', false)
            ->assertSee(route('admin.users'), false);
    }

    /** NAV-2 */
    public function test_nav_2_sidebar_can_collapse_and_remembers_the_state_in_the_browser(): void
    {
        $this->actingAs(User::factory()->create())->get(route('home'))
            ->assertSee('sixscope.sidebar', false)
            ->assertSee('Collapse sidebar')
            ->assertSee('data-language-switcher', false);
    }

    /** NAV-3 */
    public function test_nav_3_top_bar_shows_title_breadcrumb_search_and_user_menu(): void
    {
        $user = User::factory()->admin()->create(['name' => 'Ada Admin']);

        $this->actingAs($user)->get(route('screener'))
            ->assertSee('data-page-title', false)
            ->assertSee('aria-label="Breadcrumb"', false)
            ->assertSee('Stock Screener')
            ->assertSee('Search stocks')
            ->assertSee('data-user-menu', false)
            ->assertSee('Ada Admin')
            ->assertSee('Settings')
            ->assertSee('Log out');

        $this->actingAs($user)->get(route('home'))->assertSeeInOrder(['data-user-role', 'Admin']);
    }

    /** NAV-3 */
    public function test_nav_3_every_page_has_a_title_and_breadcrumbs(): void
    {
        $stock = Stock::factory()->create(['ticker' => 'BBCA', 'name' => 'Bank Central Asia']);
        $admin = User::factory()->admin()->create();

        foreach ([
            route('home') => 'Overview',
            route('screener') => 'Stock Screener',
            route('compare') => 'Compare stocks',
            route('watchlist') => 'Watchlist',
            route('settings') => 'Settings',
            route('admin.users') => 'Users',
            route('stocks.show', $stock) => 'BBCA - Bank Central Asia',
        ] as $url => $title) {
            $this->actingAs($admin)->get($url)
                ->assertOk()
                ->assertSee('<title>'.$title.' - SixScope</title>', false)
                ->assertSee('aria-label="Breadcrumb"', false);
        }
    }

    /** NAV-4 */
    public function test_nav_4_stock_page_is_not_a_sidebar_item(): void
    {
        $stock = Stock::factory()->create(['ticker' => 'BBCA']);

        $this->actingAs(User::factory()->create())->get(route('stocks.show', $stock))
            ->assertOk()
            ->assertDontSee('data-nav="stocks"', false);
    }

    /** NAV-5 */
    public function test_nav_5_footer_shows_disclaimer_and_latest_as_of_time(): void
    {
        Stock::factory()->create(['as_of' => '2026-12-15 07:15:00']);
        Stock::factory()->create(['as_of' => '2026-12-14 03:00:00']);
        Stock::factory()->create(['as_of' => null]);

        $this->actingAs(User::factory()->create())->get(route('home'))
            ->assertSee('For research purposes only. Not investment advice.')
            ->assertSee('As of', false)
            ->assertSee('14:15 WIB')
            ->assertSee('delayed');
    }

    /** NAV-5 */
    public function test_nav_5_footer_hides_as_of_when_there_are_no_quotes(): void
    {
        $this->actingAs(User::factory()->create())->get(route('home'))
            ->assertSee('For research purposes only. Not investment advice.')
            ->assertDontSee('data-as-of', false);
    }

    /** NAV-6 */
    public function test_nav_6_root_is_the_overview_and_login_lands_there(): void
    {
        $this->assertSame('/', route('home', [], false));
        $this->assertSame('/', config('fortify.home'));

        $user = User::factory()->create(['password' => 'password123']);
        $this->post('/login', ['email' => $user->email, 'password' => 'password123'])->assertRedirect('/');

        Livewire::actingAs($user)->test(Home::class)->assertOk();
    }

    /** NAV-1 */
    public function test_guest_pages_use_the_plain_auth_layout_without_a_sidebar(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('data-sidebar', false)
            ->assertSee('SixScope');
    }
}
