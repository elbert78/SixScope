<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold">{{ __('admin.users_title') }}</h1>
        <p class="text-sm text-gray-400">{{ __('admin.users_intro') }}</p>
    </div>

    @if ($message)
        <div class="rounded-lg border border-positive/40 bg-positive/10 px-4 py-3 text-sm text-positive" role="status">{{ $message }}</div>
    @endif
    @if ($error)
        <div class="rounded-lg border border-negative/40 bg-negative/10 px-4 py-3 text-sm text-negative" role="alert">{{ $error }}</div>
    @endif

    <x-panel :title="__('admin.invite_title')">
        <form wire:submit="invite" class="grid gap-4 sm:grid-cols-[1fr_auto_auto] sm:items-end">
            <div>
                <label for="inviteEmail" class="label">{{ __('admin.invite_email') }}</label>
                <input id="inviteEmail" type="email" wire:model="inviteEmail" class="input" required>
                @error('inviteEmail')<p class="mt-1 text-sm text-negative">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="inviteRole" class="label">{{ __('admin.invite_role') }}</label>
                <select id="inviteRole" wire:model="inviteRole" class="input">
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}">{{ __('admin.role_'.$role->value) }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn">{{ __('admin.invite_submit') }}</button>
        </form>

        @if ($inviteLink)
            <div class="mt-4">
                <label for="inviteLink" class="label">{{ __('admin.invite_link') }}</label>
                <input id="inviteLink" type="text" readonly value="{{ $inviteLink }}" class="input font-mono" onfocus="this.select()">
                <p class="mt-1 text-xs text-gray-400">{{ __('admin.invite_link_hint') }}</p>
            </div>
        @endif
    </x-panel>

    <x-panel :title="__('admin.pending_invites')">
        @if ($invites->isEmpty())
            <p class="text-sm text-gray-400">{{ __('admin.no_pending_invites') }}</p>
        @else
            <ul class="divide-y divide-navy-700">
                @foreach ($invites as $invite)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2 text-sm" wire:key="invite-{{ $invite->id }}">
                        <span>{{ $invite->email }} <span class="text-gray-400">({{ __('admin.role_'.$invite->role->value) }})</span></span>
                        <span class="flex items-center gap-3">
                            <span class="text-gray-400">{{ __('admin.expires') }} {{ $invite->expires_at->format('j M Y') }}</span>
                            <button type="button" wire:click="revokeInvite({{ $invite->id }})" class="btn-secondary">{{ __('admin.revoke') }}</button>
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-panel>

    <x-panel :title="__('admin.users_list')">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-left text-gray-400">
                    <tr>
                        <th class="py-2 pr-4">{{ __('admin.name') }}</th>
                        <th class="py-2 pr-4">{{ __('admin.email') }}</th>
                        <th class="py-2 pr-4">{{ __('admin.role') }}</th>
                        <th class="py-2 pr-4">{{ __('admin.status') }}</th>
                        <th class="py-2 pr-4">{{ __('admin.created') }}</th>
                        <th class="py-2">{{ __('admin.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-navy-700">
                    @foreach ($users as $user)
                        @php($isSelf = $user->is(auth()->user()))
                        <tr wire:key="user-{{ $user->id }}">
                            <td class="py-2 pr-4">{{ $user->name }}@if ($isSelf) <span class="text-gray-400">({{ __('admin.you') }})</span>@endif</td>
                            <td class="py-2 pr-4">{{ $user->email }}</td>
                            <td class="py-2 pr-4">
                                <select class="input" aria-label="{{ __('admin.role') }}" @disabled($isSelf)
                                    wire:change="changeRole({{ $user->id }}, $event.target.value)">
                                    @foreach ($roles as $role)
                                        <option value="{{ $role->value }}" @selected($user->role === $role)>{{ __('admin.role_'.$role->value) }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="py-2 pr-4">
                                @if ($user->isDeactivated())
                                    <span class="text-negative">{{ __('admin.status_deactivated') }}</span>
                                @else
                                    <span class="text-positive">{{ __('admin.status_active') }}</span>
                                @endif
                            </td>
                            <td class="py-2 pr-4">{{ $user->created_at->format('j M Y') }}</td>
                            <td class="py-2">
                                @if ($user->isDeactivated())
                                    <button type="button" wire:click="reactivate({{ $user->id }})" class="btn-secondary">{{ __('admin.reactivate') }}</button>
                                @elseif (! $isSelf)
                                    <button type="button" wire:click="deactivate({{ $user->id }})" class="btn-secondary">{{ __('admin.deactivate') }}</button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-panel>
</div>
