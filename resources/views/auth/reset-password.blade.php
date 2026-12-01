<x-layouts.app title="Reset password">
    <x-auth.card heading="Reset your password" subheading="Choose a new password for your account.">
        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $request->route('token') }}">
            <x-auth.field name="email" label="Email" type="email" :value="$request->email" required autocomplete="email" />
            <x-auth.field name="password" label="New password" type="password" required autofocus autocomplete="new-password" />
            <x-auth.field name="password_confirmation" label="Confirm password" type="password" required autocomplete="new-password" />
            <button type="submit" class="btn w-full">Reset password</button>
        </form>
    </x-auth.card>
</x-layouts.app>
