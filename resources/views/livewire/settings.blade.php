<div class="mx-auto max-w-2xl space-y-6">
    <h1 class="text-2xl font-bold">{{ __('settings.title') }}</h1>

    <x-panel :title="__('settings.account_details')">
        @if ($profileMessage)
            <div class="mb-4 rounded-lg border border-positive/40 bg-positive/10 px-3 py-2 text-sm text-positive" role="status">{{ $profileMessage }}</div>
        @endif
        <form wire:submit="updateProfile" class="space-y-4">
            <div>
                <label for="name" class="label">{{ __('settings.full_name') }}</label>
                <input id="name" type="text" wire:model="name" class="input" required>
                @error('name')<p class="mt-1 text-sm text-negative">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="email" class="label">{{ __('settings.email') }}</label>
                <input id="email" type="email" wire:model="email" class="input" required>
                @error('email')<p class="mt-1 text-sm text-negative">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="btn">{{ __('settings.save_changes') }}</button>
        </form>
    </x-panel>

    <x-panel :title="__('settings.change_password')">
        @if ($passwordMessage)
            <div class="mb-4 rounded-lg border border-positive/40 bg-positive/10 px-3 py-2 text-sm text-positive" role="status">{{ $passwordMessage }}</div>
        @endif
        <form wire:submit="updatePassword" class="space-y-4">
            <div>
                <label for="current_password" class="label">{{ __('settings.current_password') }}</label>
                <input id="current_password" type="password" wire:model="current_password" class="input" autocomplete="current-password">
                @error('current_password')<p class="mt-1 text-sm text-negative">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password" class="label">{{ __('settings.new_password') }}</label>
                <input id="password" type="password" wire:model="password" class="input" autocomplete="new-password">
                @error('password')<p class="mt-1 text-sm text-negative">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password_confirmation" class="label">{{ __('settings.confirm_new_password') }}</label>
                <input id="password_confirmation" type="password" wire:model="password_confirmation" class="input" autocomplete="new-password">
            </div>
            <button type="submit" class="btn">{{ __('settings.update_password') }}</button>
        </form>
    </x-panel>

    <x-panel :title="__('settings.language')">
        @if ($localeMessage)
            <div class="mb-4 rounded-lg border border-positive/40 bg-positive/10 px-3 py-2 text-sm text-positive" role="status">{{ $localeMessage }}</div>
        @endif
        <form wire:submit="updateLocale" class="space-y-4">
            <div>
                <label for="locale" class="label">{{ __('settings.language_label') }}</label>
                <select id="locale" wire:model="locale" class="input">
                    @foreach (\App\Livewire\Settings::LOCALES as $code)
                        <option value="{{ $code }}">{{ __('settings.locale_'.$code) }}</option>
                    @endforeach
                </select>
                @error('locale')<p class="mt-1 text-sm text-negative">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="btn">{{ __('settings.save_language') }}</button>
        </form>
    </x-panel>

    @if ($user->isAdmin())
        <x-panel :title="__('settings.two_factor.title')">
            <p class="mb-4 text-sm text-gray-400">{{ __('settings.two_factor.intro') }}</p>

            @if ($twoFactorEnabled)
                <p class="mb-4 text-sm text-positive">{{ __('settings.two_factor.enabled') }}</p>
                @if ($showRecoveryCodes)
                    <div class="mb-4">
                        <h3 class="label">{{ __('settings.two_factor.recovery_codes') }}</h3>
                        <p class="mb-2 text-sm text-gray-400">{{ __('settings.two_factor.recovery_hint') }}</p>
                        <ul class="rounded-lg border border-navy-600 bg-navy-900 p-3 font-mono text-sm">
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
                    <button type="button" wire:click="disableTwoFactor" class="btn-secondary">{{ __('settings.two_factor.disable') }}</button>
                </div>
            @elseif ($twoFactorPending)
                <p class="mb-3 text-sm text-gray-300">{{ __('settings.two_factor.pending') }}</p>
                <div class="mb-3 inline-block rounded-lg bg-white p-2">{!! $user->twoFactorQrCodeSvg() !!}</div>
                <p class="mb-4 font-mono text-sm text-gray-400">{{ __('settings.two_factor.secret', ['key' => decrypt($user->two_factor_secret)]) }}</p>
                <form wire:submit="confirmTwoFactor" class="space-y-4">
                    <div>
                        <label for="twoFactorCode" class="label">{{ __('settings.two_factor.code') }}</label>
                        <input id="twoFactorCode" type="text" inputmode="numeric" wire:model="twoFactorCode" class="input" autocomplete="one-time-code">
                        @error('code')<p class="mt-1 text-sm text-negative">{{ $message }}</p>@enderror
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="btn">{{ __('settings.two_factor.confirm') }}</button>
                        <button type="button" wire:click="disableTwoFactor" class="btn-secondary">{{ __('settings.two_factor.disable') }}</button>
                    </div>
                </form>
            @else
                <p class="mb-4 text-sm text-gray-300">{{ __('settings.two_factor.disabled') }}</p>
                <button type="button" wire:click="enableTwoFactor" class="btn">{{ __('settings.two_factor.enable') }}</button>
            @endif
        </x-panel>
    @endif

    <x-panel :title="__('settings.session')">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn-secondary">{{ __('settings.log_out') }}</button>
        </form>
    </x-panel>
</div>
