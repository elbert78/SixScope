<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Admin\Users;
use App\Models\Invite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminUsersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_adm_1_lists_users_with_role_and_status(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Ada Admin']);
        User::factory()->deactivated()->create(['name' => 'Gone Member']);

        Livewire::actingAs($admin)->test(Users::class)
            ->assertSee('Ada Admin')
            ->assertSee('Gone Member')
            ->assertSee(__('admin.status_deactivated'))
            ->assertSee(__('admin.status_active'));
    }

    public function test_adm_1_component_is_forbidden_for_members_via_route(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.users'))->assertForbidden();
    }

    public function test_adm_1_admin_can_create_invite_and_sees_link(): void
    {
        $admin = User::factory()->admin()->create();

        $component = Livewire::actingAs($admin)->test(Users::class)
            ->set('inviteEmail', 'new@example.com')
            ->set('inviteRole', 'admin')
            ->call('invite')
            ->assertHasNoErrors();

        $invite = Invite::firstOrFail();
        $this->assertSame('new@example.com', $invite->email);
        $this->assertSame(UserRole::Admin, $invite->role);
        $this->assertSame($admin->id, $invite->invited_by);

        $link = $component->get('inviteLink');
        $this->assertStringStartsWith(url('/invites').'/', $link);
        $token = basename($link);
        $this->assertSame($invite->id, Invite::findValidByToken($token)?->id);
    }

    public function test_adm_1_invite_rejects_existing_user_and_bad_role(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        Livewire::actingAs(User::factory()->admin()->create())->test(Users::class)
            ->set('inviteEmail', 'taken@example.com')
            ->call('invite')
            ->assertHasErrors('inviteEmail')
            ->set('inviteEmail', 'ok@example.com')
            ->set('inviteRole', 'owner')
            ->call('invite')
            ->assertHasErrors('inviteRole');
    }

    public function test_adm_1_pending_invites_are_listed_and_can_be_revoked(): void
    {
        $invite = Invite::factory()->create(['email' => 'pending@example.com']);
        Invite::factory()->accepted()->create(['email' => 'used@example.com']);
        Invite::factory()->expired()->create(['email' => 'old@example.com']);

        Livewire::actingAs(User::factory()->admin()->create())->test(Users::class)
            ->assertSee('pending@example.com')
            ->assertDontSee('used@example.com')
            ->assertDontSee('old@example.com')
            ->call('revokeInvite', $invite->id)
            ->assertDontSee('pending@example.com');

        $this->assertDatabaseMissing('invites', ['id' => $invite->id]);
    }

    public function test_adm_1_admin_can_change_role(): void
    {
        $member = User::factory()->create();

        Livewire::actingAs(User::factory()->admin()->create())->test(Users::class)
            ->call('changeRole', $member->id, 'admin');

        $this->assertTrue($member->fresh()->isAdmin());
    }

    public function test_adm_1_admin_cannot_demote_self(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)->test(Users::class)
            ->call('changeRole', $admin->id, 'member')
            ->assertSee(__('admin.cannot_change_self'));

        $this->assertTrue($admin->fresh()->isAdmin());
    }

    public function test_adm_1_admin_can_deactivate_and_reactivate(): void
    {
        $member = User::factory()->create();

        $component = Livewire::actingAs(User::factory()->admin()->create())->test(Users::class)
            ->call('deactivate', $member->id);
        $this->assertTrue($member->fresh()->isDeactivated());

        $component->call('reactivate', $member->id);
        $this->assertFalse($member->fresh()->isDeactivated());
    }

    public function test_adm_1_admin_cannot_deactivate_self(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)->test(Users::class)
            ->call('deactivate', $admin->id)
            ->assertSee(__('admin.cannot_deactivate_self'));

        $this->assertFalse($admin->fresh()->isDeactivated());
    }
}
