<x-layouts.app title="Log in">
    <div class="mx-auto max-w-md">
        <x-panel>
            <h1 class="mb-4 text-xl font-bold">Log in</h1>
            @if (session('status'))
                <p class="mb-3 text-sm text-positive">{{ session('status') }}</p>
            @endif
            <form method="POST" action="{{ route('login') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="label">Email</label>
                    <input id="email" name="email" type="email" class="input" value="{{ old('email') }}" required>
                    @error('email')<p class="mt-1 text-sm text-negative">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password" class="label">Password</label>
                    <input id="password" name="password" type="password" class="input" value="" required>
                    @error('password')<p class="mt-1 text-sm text-negative">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn w-full">Log in</button>
            </form>
            <p class="mt-4 text-sm text-gray-400"><a class="text-accent hover:underline" href="{{ route('password.request') }}">Forgot password?</a> · <a class="text-accent hover:underline" href="{{ route('register') }}">Create an account</a></p>
        </x-panel>
    </div>
</x-layouts.app>
