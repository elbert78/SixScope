<x-layouts.app title="Forgot password">
    <div class="mx-auto max-w-md">
        <x-panel>
            <h1 class="mb-4 text-xl font-bold">Forgot password</h1>
            @if (session('status'))
                <p class="mb-3 text-sm text-positive">{{ session('status') }}</p>
            @endif
            <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="label">Email</label>
                    <input id="email" name="email" type="email" class="input" value="{{ old('email') }}" required>
                    @error('email')<p class="mt-1 text-sm text-negative">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn w-full">Email reset link</button>
            </form>
            
        </x-panel>
    </div>
</x-layouts.app>
