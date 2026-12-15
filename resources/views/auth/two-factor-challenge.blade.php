<x-layouts.auth :title="__('auth.two_factor.heading')">
    <x-auth.card :heading="__('auth.two_factor.heading')" :subheading="__('auth.two_factor.subheading')">
        <form method="POST" action="{{ route('two-factor.login.store') }}" class="space-y-4">
            @csrf
            <x-auth.field name="code" :label="__('auth.two_factor.code')" autofocus autocomplete="one-time-code" inputmode="numeric" />
            <x-auth.field name="recovery_code" :label="__('auth.two_factor.recovery_code')" autocomplete="off" />
            <button type="submit" class="btn w-full">{{ __('auth.two_factor.submit') }}</button>
        </form>
    </x-auth.card>
</x-layouts.auth>
