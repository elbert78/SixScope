<x-layouts.app title="Register">
    <div class="mx-auto max-w-md">
        <x-panel>
            <h1 class="mb-4 text-xl font-bold">Register</h1>
            @if (session('status'))
                <p class="mb-3 text-sm text-positive">{{ session('status') }}</p>
            @endif
            <form method="POST" action="{{ route('register') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="name" class="label">Name</label>
                    <input id="name" name="name" type="text" class="input" value="{{ old('name') }}" required>
                    @error('name')<p class="mt-1 text-sm text-negative">{{ $message }}</p>@enderror
                </div>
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
                <div>
                    <label for="password_confirmation" class="label">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" class="input" value="" required>
                    @error('password_confirmation')<p class="mt-1 text-sm text-negative">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn w-full">Register</button>
            </form>
            <p class="mt-4 text-sm text-gray-400">Already registered? <a class="text-accent hover:underline" href="{{ route('login') }}">Log in</a></p>
        </x-panel>
    </div>
</x-layouts.app>
