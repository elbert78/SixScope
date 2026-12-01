<x-layouts.app title="Forgot password">
    <x-auth.card heading="Forgot your password?" subheading="Enter your email and we will send you a reset link.">
        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf
            <x-auth.field name="email" label="Email" type="email" required autofocus autocomplete="email" />
            <button type="submit" class="btn w-full">Email reset link</button>
        </form>
        <x-slot:footer><a class="text-accent hover:underline" href="{{ route('login') }}">Back to log in</a></x-slot:footer>
    </x-auth.card>
</x-layouts.app>
