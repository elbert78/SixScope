<x-layouts.auth :title="__('auth.reset.title')">
    <x-auth.card :heading="__('auth.reset.heading')" :subheading="__('auth.reset.subheading')">
        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $request->route('token') }}">
            <x-auth.field name="email" :label="__('auth.reset.email')" type="email" :value="$request->email" required autocomplete="email" />
            <x-auth.field name="password" :label="__('auth.reset.password')" type="password" required autofocus autocomplete="new-password" />
            <x-auth.field name="password_confirmation" :label="__('auth.reset.password_confirmation')" type="password" required autocomplete="new-password" />
            <button type="submit" class="btn mt-1 h-11 w-full">{{ __('auth.reset.submit') }}</button>
        </form>
    </x-auth.card>
</x-layouts.auth>
