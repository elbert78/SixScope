<div class="mx-auto max-w-2xl space-y-6">
    <h1 class="text-2xl font-bold">Profile</h1>

    <x-panel title="Account details">
        @if ($profileMessage)
            <div class="mb-4 rounded-lg border border-positive/40 bg-positive/10 px-3 py-2 text-sm text-positive" role="status">{{ $profileMessage }}</div>
        @endif
        <form wire:submit="updateProfile" class="space-y-4">
            <div>
                <label for="name" class="label">Full name</label>
                <input id="name" type="text" wire:model="name" class="input" required>
                @error('name')<p class="mt-1 text-sm text-negative">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="email" class="label">Email</label>
                <input id="email" type="email" wire:model="email" class="input" required>
                @error('email')<p class="mt-1 text-sm text-negative">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="btn">Save changes</button>
        </form>
    </x-panel>

    <x-panel title="Change password">
        @if ($passwordMessage)
            <div class="mb-4 rounded-lg border border-positive/40 bg-positive/10 px-3 py-2 text-sm text-positive" role="status">{{ $passwordMessage }}</div>
        @endif
        <form wire:submit="updatePassword" class="space-y-4">
            <div>
                <label for="current_password" class="label">Current password</label>
                <input id="current_password" type="password" wire:model="current_password" class="input" autocomplete="current-password">
                @error('current_password')<p class="mt-1 text-sm text-negative">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password" class="label">New password</label>
                <input id="password" type="password" wire:model="password" class="input" autocomplete="new-password">
                @error('password')<p class="mt-1 text-sm text-negative">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password_confirmation" class="label">Confirm new password</label>
                <input id="password_confirmation" type="password" wire:model="password_confirmation" class="input" autocomplete="new-password">
            </div>
            <button type="submit" class="btn">Update password</button>
        </form>
    </x-panel>

    <x-panel title="Session">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn-secondary">Log out</button>
        </form>
    </x-panel>
</div>
