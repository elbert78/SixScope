<x-layouts.auth :title="__('auth.forgot.title')">
    <x-auth.card :heading="__('auth.forgot.heading')" :subheading="__('auth.forgot.subheading')">
        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf
            <x-auth.field name="email" :label="__('auth.forgot.email')" type="email" required autofocus autocomplete="email" />
            <button type="submit" class="btn mt-1 h-11 w-full">{{ __('auth.forgot.submit') }}</button>
        </form>
        <x-slot:footer>
            <a class="inline-flex min-h-11 items-center gap-1.5 rounded font-medium text-accent hover:underline sm:min-h-0" href="{{ route('login') }}">
                <x-icon name="chevron-left" class="size-4" />{{ __('auth.forgot.back') }}
            </a>
        </x-slot:footer>
    </x-auth.card>
</x-layouts.auth>
