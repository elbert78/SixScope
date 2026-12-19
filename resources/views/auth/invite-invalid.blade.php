<x-layouts.auth :title="__('auth.invite.invalid_heading')">
    <x-auth.card icon="warning" tone="warning" :heading="__('auth.invite.invalid_heading')" :subheading="__('auth.invite.invalid_body')">
        <a class="btn h-11 w-full" href="{{ route('login') }}">
            <x-icon name="chevron-left" class="size-4" />{{ __('auth.invite.back_to_login') }}
        </a>
    </x-auth.card>
</x-layouts.auth>
