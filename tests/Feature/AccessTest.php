<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_adm_1_admin_middleware_blocks_members(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/users')->assertForbidden();
    }

    public function test_adm_1_admin_middleware_allows_admins(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/admin/users')->assertOk();
    }

    public function test_users_default_to_member_role_and_english(): void
    {
        $user = User::factory()->create();

        $this->assertFalse($user->fresh()->isAdmin());
        $this->assertSame('en', $user->fresh()->locale);
        $this->assertNull($user->fresh()->deactivated_at);
    }

    public function test_layout_links_admin_only_for_admins(): void
    {
        $this->actingAs(User::factory()->create())->get('/settings')->assertDontSee(route('admin.users'), false);
        $this->actingAs(User::factory()->admin()->create())->get('/settings')->assertSee(route('admin.users'), false);
    }

    public function test_login_page_has_no_register_link_or_nav(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('/register', false)->assertDontSee('livewire-global-search', false);
    }

    public function test_seeder_creates_only_the_demo_admin(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 1);
        $this->assertTrue(User::where('email', 'demo@sixscope.test')->firstOrFail()->isAdmin());
        $this->assertDatabaseCount('stocks', 0);
    }
}
