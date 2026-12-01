<x-layouts.app title="Reset password">
    <div class="mx-auto max-w-md">
        <x-panel>
            <h1 class="mb-4 text-xl font-bold">Reset password</h1>
            @if (session('status'))
                <p class="mb-3 text-sm text-positive">{{ session('status') }}</p>
            @endif
            <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $request->route('token') }}">
                <div>
                    <label for="email" class="label">Email</label>
                    <input id="email" name="email" type="email" class="input" value="{{ old('email', $request->email) }}" required>
                    @error('email')<p class="mt-1 text-sm text-negative">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password" class="label">Password</label>
                    <input id="password" name="password" type="password" class="input" value="" required>
                    @error('password')<p class="mt-1 text-sm text-negative">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password_confirmation" class="label">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" class="input" value="" required>
                    @error('password_confirmation')<p class="mt-1 text-sm text-negative">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn w-full">Reset password</button>
            </form>
            
        </x-panel>
    </div>
</x-layouts.app>
