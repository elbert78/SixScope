<x-layouts.auth :title="__('auth.forgot.title')">
    <x-auth.card :heading="__('auth.forgot.heading')" :subheading="__('auth.forgot.subheading')">
        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf
            <x-auth.field name="email" :label="__('auth.forgot.email')" type="email" required autofocus autocomplete="email" />
            <button type="submit" class="btn w-full">{{ __('auth.forgot.submit') }}</button>
        </form>
        <x-slot:footer><a class="text-accent hover:underline" href="{{ route('login') }}">{{ __('auth.forgot.back') }}</a></x-slot:footer>
    </x-auth.card>
</x-layouts.auth>
