<x-layouts.app title="Log in">
    <x-auth.card heading="Welcome back" subheading="Log in to manage your Watchlist.">
        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf
            <x-auth.field name="email" label="Email" type="email" required autofocus autocomplete="email" />
            <x-auth.field name="password" label="Password" type="password" required autocomplete="current-password" />
            <div class="flex items-center justify-between text-sm">
                <label class="flex items-center gap-2 text-gray-300">
                    <input type="checkbox" name="remember" value="1" class="rounded border-navy-600 bg-navy-900 text-accent focus:ring-accent">
                    Remember me
                </label>
                <a class="text-accent hover:underline" href="{{ route('password.request') }}">Forgot password?</a>
            </div>
            <button type="submit" class="btn w-full">Log in</button>
        </form>
        <x-slot:footer>No account yet? <a class="text-accent hover:underline" href="{{ route('register') }}">Create one</a></x-slot:footer>
    </x-auth.card>
</x-layouts.app>
