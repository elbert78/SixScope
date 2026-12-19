<div>
    <x-page-heading :title="__('settings.title')" :subtitle="__('settings.subtitle')" />

    {{-- Rows line up across both columns: Account | Password, Language | Two-factor (admins) or Session. --}}
    <div class="grid grid-cols-2 gap-5">
        <x-card :title="__('settings.account_details')" :subtitle="__('settings.account_subtitle')" data-card="account">
            @if ($profileMessage)
                <div class="alert-success mb-4" role="status"><x-icon name="check-circle" class="size-5 shrink-0" />{{ $profileMessage }}</div>
            @endif
            <form wire:submit="updateProfile" class="space-y-4">
                <div>
                    <label for="name" class="label">{{ __('settings.full_name') }}</label>
                    <input id="name" type="text" wire:model="name" class="input" autocomplete="name" required>
                    @error('name')<p class="mt-1.5 text-xs text-negative" role="alert">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="email" class="label">{{ __('settings.email') }}</label>
                    <input id="email" type="email" wire:model="email" class="input" autocomplete="email" required>
                    @error('email')<p class="mt-1.5 text-xs text-negative" role="alert">{{ $message }}</p>@enderror
                </div>
                <div class="pt-1">
                    <button type="submit" class="btn">{{ __('settings.save_changes') }}</button>
                </div>
            </form>
        </x-card>
        <x-card :title="__('settings.change_password')" :subtitle="__('settings.password_subtitle')" data-card="password">
            @if ($passwordMessage)
                <div class="alert-success mb-4" role="status"><x-icon name="check-circle" class="size-5 shrink-0" />{{ $passwordMessage }}</div>
            @endif
            <form wire:submit="updatePassword" class="space-y-4">
                <div>
                    <label for="current_password" class="label">{{ __('settings.current_password') }}</label>
                    <input id="current_password" type="password" wire:model="current_password" class="input" autocomplete="current-password">
                    @error('current_password')<p class="mt-1.5 text-xs text-negative" role="alert">{{ $message }}</p>@enderror
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="password" class="label">{{ __('settings.new_password') }}</label>
                        <input id="password" type="password" wire:model="password" class="input" autocomplete="new-password">
                        @error('password')<p class="mt-1.5 text-xs text-negative" role="alert">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="label">{{ __('settings.confirm_new_password') }}</label>
                        <input id="password_confirmation" type="password" wire:model="password_confirmation" class="input" autocomplete="new-password">
                    </div>
                </div>
                <div class="pt-1">
                    <button type="submit" class="btn">{{ __('settings.update_password') }}</button>
                </div>
            </form>
        </x-card>
        <x-card :title="__('settings.language')" :subtitle="__('settings.language_subtitle')" data-card="language">
            <form wire:submit="updateLocale" class="flex items-end gap-3">
                <div class="min-w-0 flex-1">
                    <label for="locale" class="label">{{ __('settings.language_label') }}</label>
                    <select id="locale" wire:model="locale" class="input">
                        @foreach (\App\Livewire\Settings::LOCALES as $code)
                            <option value="{{ $code }}">{{ __('settings.locale_'.$code) }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn-secondary">{{ __('settings.save_language') }}</button>
            </form>
            @error('locale')<p class="mt-1.5 text-xs text-negative" role="alert">{{ $message }}</p>@enderror
        </x-card>
        @if ($user->isAdmin())
            <x-card :title="__('settings.two_factor.title')" :subtitle="__('settings.two_factor.intro')" data-card="two-factor">
                <x-slot:actions>
                    @if ($twoFactorEnabled)
                        <x-badge tone="positive" dot>{{ __('settings.two_factor.on') }}</x-badge>
                    @elseif ($twoFactorPending)
                        <x-badge tone="warning">{{ __('settings.two_factor.setup') }}</x-badge>
                    @else
                        <x-badge tone="muted">{{ __('settings.two_factor.off') }}</x-badge>
                    @endif
                </x-slot:actions>

                @if ($twoFactorEnabled)
                    <div class="alert-success mb-4"><x-icon name="shield" class="size-5 shrink-0" />{{ __('settings.two_factor.enabled') }}</div>
                    @if ($showRecoveryCodes)
                        <div class="mb-4">
                            <h3 class="label">{{ __('settings.two_factor.recovery_codes') }}</h3>
                            <p class="mb-2 text-[13px] text-muted">{{ __('settings.two_factor.recovery_hint') }}</p>
                            <ul class="grid grid-cols-2 gap-x-4 gap-y-1 rounded-xl border border-line-strong bg-navy-950 p-3 font-mono text-sm text-primary">
                                @foreach ($user->recoveryCodes() as $code)
                                    <li>{{ $code }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <div class="flex flex-wrap gap-2">
                        @unless ($showRecoveryCodes)
                            <button type="button" wire:click="$set('showRecoveryCodes', true)" class="btn-secondary">{{ __('settings.two_factor.show_codes') }}</button>
                        @endunless
                        <button type="button" wire:click="regenerateRecoveryCodes" class="btn-secondary">{{ __('settings.two_factor.regenerate') }}</button>
                        <button type="button" wire:click="disableTwoFactor" class="btn-ghost hover:text-negative">{{ __('settings.two_factor.disable') }}</button>
                    </div>
                @elseif ($twoFactorPending)
                    <p class="mb-4 text-[13px] text-muted">{{ __('settings.two_factor.pending') }}</p>
                    <div class="mb-4 flex items-start gap-4">
                        <div class="inline-block shrink-0 rounded-lg bg-white p-2">{!! $user->twoFactorQrCodeSvg() !!}</div>
                        <p class="min-w-0 font-mono text-xs leading-5 break-all text-muted">{{ __('settings.two_factor.secret', ['key' => decrypt($user->two_factor_secret)]) }}</p>
                    </div>
                    <form wire:submit="confirmTwoFactor" class="space-y-4">
                        <div>
                            <label for="twoFactorCode" class="label">{{ __('settings.two_factor.code') }}</label>
                            <input id="twoFactorCode" type="text" inputmode="numeric" wire:model="twoFactorCode" class="input tabular-nums" autocomplete="one-time-code">
                            @error('code')<p class="mt-1.5 text-xs text-negative" role="alert">{{ $message }}</p>@enderror
                        </div>
                        <div class="flex gap-2">
                            <button type="submit" class="btn">{{ __('settings.two_factor.confirm') }}</button>
                            <button type="button" wire:click="disableTwoFactor" class="btn-secondary">{{ __('settings.two_factor.disable') }}</button>
                        </div>
                    </form>
                @else
                    <p class="mb-4 text-[13px] text-muted">{{ __('settings.two_factor.disabled') }}</p>
                    <button type="button" wire:click="enableTwoFactor" class="btn"><x-icon name="shield" class="size-4" />{{ __('settings.two_factor.enable') }}</button>
                @endif
            </x-card>
        @endif

        <x-card @class(['flex flex-col justify-center', 'col-span-2' => $user->isAdmin()]) data-card="session">
            <div class="flex items-center justify-between gap-4">
                <div class="flex min-w-0 items-center gap-3">
                    <x-icon-tile icon="logout" size="lg" />
                    <div class="min-w-0">
                        <h2 class="panel-title">{{ __('settings.session') }}</h2>
                        <p class="panel-subtitle break-words">{{ __('settings.session_subtitle', ['email' => $user->email]) }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn-secondary"><x-icon name="logout" class="size-4" />{{ __('settings.log_out') }}</button>
                </form>
            </div>
        </x-card>
    </div>
</div>
