@use('App\Support\Format')
<div>
    <x-page-heading :title="__('admin.users_title')" :chip="trans_choice('admin.user_count', $users->count(), ['count' => Format::number((float) $users->count())])" :subtitle="__('admin.users_intro')" />

    <div class="space-y-5">
        <x-admin-tabs />

        @if ($message)
            <div class="alert-success" role="status"><x-icon name="check-circle" class="size-5 shrink-0" />{{ $message }}</div>
        @endif
        @if ($error)
            <div class="alert-error" role="alert"><x-icon name="exclamation-circle" class="size-5 shrink-0" />{{ $error }}</div>
        @endif

        <div class="grid grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)] items-start gap-5">
            <x-card :title="__('admin.invite_title')" :subtitle="__('admin.invite_subtitle')" data-card="invite">
                <form wire:submit="invite" class="flex items-start gap-3">
                    <div class="min-w-0 flex-1">
                        <label for="inviteEmail" class="label">{{ __('admin.invite_email') }}</label>
                        <input id="inviteEmail" type="email" wire:model="inviteEmail" class="input" placeholder="{{ __('admin.invite_email_placeholder') }}" autocomplete="off" required>
                        @error('inviteEmail')<p class="mt-1.5 text-xs text-negative" role="alert">{{ $message }}</p>@enderror
                    </div>
                    <div class="w-32 shrink-0">
                        <label for="inviteRole" class="label">{{ __('admin.invite_role') }}</label>
                        <select id="inviteRole" wire:model="inviteRole" class="input">
                            @foreach ($roles as $role)
                                <option value="{{ $role->value }}">{{ __('admin.role_'.$role->value) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="shrink-0 pt-[26px]">
                        <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="invite"><x-icon name="user-plus" class="size-4" />{{ __('admin.invite_submit') }}</button>
                    </div>
                </form>

                @if ($inviteLink)
                    <div class="mt-4 rounded-xl border border-accent/30 bg-accent/5 p-3.5" data-invite-link>
                        <label for="inviteLink" class="label !text-accent">{{ __('admin.invite_link') }}</label>
                        <input id="inviteLink" type="text" readonly value="{{ $inviteLink }}" class="input font-mono text-xs" onfocus="this.select()">
                        <p class="mt-1.5 text-xs text-muted">{{ __('admin.invite_link_hint') }}</p>
                    </div>
                @endif
            </x-card>

            <x-card flush :title="__('admin.pending_invites')" :subtitle="__('admin.pending_subtitle')" data-card="pending-invites">
                <x-slot:actions>
                    <span class="chip tabular-nums">{{ Format::number((float) $invites->count()) }}</span>
                </x-slot:actions>
                @if ($invites->isEmpty())
                    <div class="border-t border-line">
                        <x-empty-state compact embedded>{{ __('admin.no_pending_invites') }}</x-empty-state>
                    </div>
                @else
                    <ul class="border-t border-line">
                        @foreach ($invites as $invite)
                            <li class="flex min-h-14 items-center gap-3 border-b border-line/70 px-5 py-2 text-[13px] last:border-b-0" wire:key="invite-{{ $invite->id }}">
                                <x-icon-tile icon="user-plus" color="blue" />
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-medium text-primary">{{ $invite->email }}</p>
                                    <p class="text-xs text-subtle">{{ __('admin.expires') }} <span class="tabular-nums">{{ Format::date($invite->expires_at) }}</span></p>
                                </div>
                                <x-badge :tone="$invite->role->value === 'admin' ? 'orange' : 'muted'">{{ __('admin.role_'.$invite->role->value) }}</x-badge>
                                <button type="button" wire:click="revokeInvite({{ $invite->id }})" class="btn-ghost btn-sm hover:text-negative">{{ __('admin.revoke') }}</button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        </div>

        <x-card flush :title="__('admin.users_list')" class="overflow-x-auto" data-card="users">
            <table class="w-full">
                <thead>
                    <tr class="table-head border-t">
                        <th class="px-5 font-medium">{{ __('admin.name') }}</th>
                        <th class="px-4 font-medium">{{ __('admin.email') }}</th>
                        <th class="w-40 px-4 font-medium">{{ __('admin.role') }}</th>
                        <th class="px-4 font-medium">{{ __('admin.status') }}</th>
                        <th class="px-4 text-right font-medium">{{ __('admin.created') }}</th>
                        <th class="w-36 px-5 text-right font-medium">{{ __('admin.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        @php
                            $isSelf = $user->is(auth()->user());
                            $deactivated = $user->isDeactivated();
                        @endphp
                        <tr wire:key="user-{{ $user->id }}" class="table-row h-14" @if ($deactivated) data-deactivated @endif>
                            <td class="px-5">
                                <div class="flex items-center gap-3">
                                    <span @class(['flex size-8 shrink-0 items-center justify-center rounded-full border text-xs font-semibold', 'border-line-strong bg-raised text-primary' => ! $deactivated, 'border-line bg-navy-950 text-subtle' => $deactivated]) aria-hidden="true">{{ \Illuminate\Support\Str::of($user->name)->substr(0, 1)->upper() }}</span>
                                    <span @class(['font-medium', 'text-primary' => ! $deactivated, 'text-subtle line-through decoration-line-strong' => $deactivated])>{{ $user->name }}</span>
                                    @if ($isSelf)
                                        <x-badge tone="accent">{{ __('admin.you') }}</x-badge>
                                    @endif
                                </div>
                            </td>
                            <td @class(['px-4', 'text-muted' => ! $deactivated, 'text-subtle' => $deactivated])>{{ $user->email }}</td>
                            <td class="px-4">
                                <select class="input h-8 text-[13px]" aria-label="{{ __('admin.role') }}: {{ $user->name }}" @disabled($isSelf) @if ($isSelf) title="{{ __('admin.cannot_change_self') }}" @endif
                                    wire:change="changeRole({{ $user->id }}, $event.target.value)">
                                    @foreach ($roles as $role)
                                        <option value="{{ $role->value }}" @selected($user->role === $role)>{{ __('admin.role_'.$role->value) }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-4">
                                @if ($deactivated)
                                    <x-badge tone="negative">{{ __('admin.status_deactivated') }}</x-badge>
                                @else
                                    <x-badge tone="positive" dot>{{ __('admin.status_active') }}</x-badge>
                                @endif
                            </td>
                            <td class="cell-num px-4 text-muted">{{ Format::date($user->created_at) }}</td>
                            <td class="px-5 text-right">
                                @if ($deactivated)
                                    <button type="button" wire:click="reactivate({{ $user->id }})" class="btn-secondary btn-sm">{{ __('admin.reactivate') }}</button>
                                @elseif ($isSelf)
                                    <span class="inline-flex items-center gap-1.5 text-xs text-subtle" title="{{ __('admin.cannot_deactivate_self') }}"><x-icon name="lock" class="size-3.5" />{{ __('admin.self_protected') }}</span>
                                @else
                                    <button type="button" wire:click="deactivate({{ $user->id }})" class="btn-ghost btn-sm hover:text-negative">{{ __('admin.deactivate') }}</button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-card>
    </div>
</div>
