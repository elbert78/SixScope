<?php

namespace App\Livewire\Admin;

use App\Enums\UserRole;
use App\Models\Invite;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Users extends Component
{
    public string $inviteEmail = '';

    public string $inviteRole = 'member';

    public ?string $inviteLink = null;

    public ?string $message = null;

    public ?string $error = null;

    public function invite(): void
    {
        $validated = $this->validate([
            'inviteEmail' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'inviteRole' => ['required', Rule::enum(UserRole::class)],
        ]);

        Invite::pending()->where('email', strtolower($validated['inviteEmail']))->delete();

        [, $token] = Invite::issue($validated['inviteEmail'], UserRole::from($validated['inviteRole']), Auth::user());

        $this->inviteLink = route('invites.show', $token);
        $this->reset('inviteEmail');
        $this->flash(__('admin.invite_created'));
    }

    public function revokeInvite(int $inviteId): void
    {
        Invite::pending()->whereKey($inviteId)->delete();
        $this->flash(__('admin.invite_revoked'));
    }

    public function changeRole(int $userId, string $role): void
    {
        $user = User::findOrFail($userId);
        $newRole = UserRole::tryFrom($role);

        if (! $newRole) {
            return;
        }

        if ($this->isSelf($user)) {
            $this->flash(__('admin.cannot_change_self'), true);

            return;
        }

        $user->update(['role' => $newRole]);
        $this->flash(__('admin.role_changed', ['name' => $user->name]));
    }

    public function deactivate(int $userId): void
    {
        $user = User::findOrFail($userId);

        if ($this->isSelf($user)) {
            $this->flash(__('admin.cannot_deactivate_self'), true);

            return;
        }

        $user->update(['deactivated_at' => now()]);
        $this->flash(__('admin.user_deactivated', ['name' => $user->name]));
    }

    public function reactivate(int $userId): void
    {
        $user = User::findOrFail($userId);
        $user->update(['deactivated_at' => null]);
        $this->flash(__('admin.user_reactivated', ['name' => $user->name]));
    }

    private function isSelf(User $user): bool
    {
        return $user->is(Auth::user());
    }

    private function flash(string $message, bool $failed = false): void
    {
        $this->message = $failed ? null : $message;
        $this->error = $failed ? $message : null;
    }

    public function render()
    {
        return view('livewire.admin.users', [
            'users' => User::orderBy('name')->get(),
            'invites' => Invite::pending()->latest()->get(),
            'roles' => UserRole::cases(),
        ])->layout('components.layouts.app', [
            'title' => __('admin.users_title'),
            'breadcrumbs' => [__('nav.items.admin'), __('admin.users_title')],
        ]);
    }
}
