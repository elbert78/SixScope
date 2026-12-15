<x-layouts.auth :title="__('auth.invite.heading')">
    <x-auth.card :heading="__('auth.invite.heading')" :subheading="__('auth.invite.subheading', ['email' => $invite->email])">
        <form method="POST" action="{{ route('invites.accept', $token) }}" class="space-y-4">
            @csrf
            <x-auth.field name="name" :label="__('auth.invite.name')" required autofocus autocomplete="name" />
            <x-auth.field name="password" :label="__('auth.invite.password')" type="password" required autocomplete="new-password" />
            <x-auth.field name="password_confirmation" :label="__('auth.invite.password_confirmation')" type="password" required autocomplete="new-password" />
            <button type="submit" class="btn w-full">{{ __('auth.invite.submit') }}</button>
        </form>
    </x-auth.card>
</x-layouts.auth>
