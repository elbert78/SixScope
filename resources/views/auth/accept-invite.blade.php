<x-layouts.auth :title="__('auth.invite.heading')">
    <x-auth.card :heading="__('auth.invite.heading')" :subheading="__('auth.invite.subheading')">
        <div class="mb-5 flex items-center gap-3 rounded-control border border-accent/25 bg-accent/8 px-3.5 py-3">
            <x-icon name="user" class="size-5 shrink-0 text-accent" />
            <div class="min-w-0">
                <p class="text-xs font-medium text-muted">{{ __('auth.invite.invited_as') }}</p>
                <p class="text-sm font-semibold wrap-anywhere text-primary">{{ $invite->email }}</p>
            </div>
        </div>
        <form method="POST" action="{{ route('invites.accept', $token) }}" class="space-y-4">
            @csrf
            <x-auth.field name="name" :label="__('auth.invite.name')" required autofocus autocomplete="name" />
            <x-auth.field name="password" :label="__('auth.invite.password')" type="password" required autocomplete="new-password" />
            <x-auth.field name="password_confirmation" :label="__('auth.invite.password_confirmation')" type="password" required autocomplete="new-password" />
            <button type="submit" class="btn mt-1 h-11 w-full">{{ __('auth.invite.submit') }}</button>
        </form>
    </x-auth.card>
</x-layouts.auth>
