<x-layouts.auth :title="__('auth.invite.invalid_heading')">
    <x-auth.card :heading="__('auth.invite.invalid_heading')" :subheading="__('auth.invite.invalid_body')">
        <x-slot:footer><a class="text-accent hover:underline" href="{{ route('login') }}">{{ __('auth.invite.back_to_login') }}</a></x-slot:footer>
    </x-auth.card>
</x-layouts.auth>
