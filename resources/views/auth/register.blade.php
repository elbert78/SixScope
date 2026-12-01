<x-layouts.app title="Register">
    <x-auth.card heading="Create your account" subheading="Save stocks to a Watchlist and reuse your screens.">
        <form method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf
            <x-auth.field name="name" label="Full name" required autofocus autocomplete="name" />
            <x-auth.field name="email" label="Email" type="email" required autocomplete="email" />
            <x-auth.field name="password" label="Password" type="password" required autocomplete="new-password" />
            <p class="-mt-2 text-xs text-gray-500">At least 8 characters.</p>
            <x-auth.field name="password_confirmation" label="Confirm password" type="password" required autocomplete="new-password" />
            <button type="submit" class="btn w-full">Register</button>
        </form>
        <x-slot:footer>Already registered? <a class="text-accent hover:underline" href="{{ route('login') }}">Log in</a></x-slot:footer>
    </x-auth.card>
</x-layouts.app>
