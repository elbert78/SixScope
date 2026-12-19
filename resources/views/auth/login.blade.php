<x-layouts.auth :title="__('auth.login.title')">
    <x-auth.card :heading="__('auth.login.heading')" :subheading="__('auth.login.subheading')">
        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf
            <x-auth.field name="email" :label="__('auth.login.email')" type="email" required autofocus autocomplete="email" />
            <x-auth.field name="password" :label="__('auth.login.password')" type="password" required autocomplete="current-password" />
            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 text-sm">
                <label class="flex min-h-11 cursor-pointer items-center gap-2 text-muted hover:text-primary sm:min-h-0">
                    <input type="checkbox" name="remember" value="1" class="focus-ring size-4 rounded border-control bg-field">
                    {{ __('auth.login.remember') }}
                </label>
                <a class="inline-flex min-h-11 items-center rounded font-medium text-accent hover:underline sm:min-h-0" href="{{ route('password.request') }}">{{ __('auth.login.forgot') }}</a>
            </div>
            <button type="submit" class="btn mt-1 h-11 w-full">{{ __('auth.login.submit') }}</button>
        </form>
        <x-slot:footer>
            <p class="flex items-start gap-2.5">
                <x-icon name="user-plus" class="mt-0.5 size-4 shrink-0 text-accent" />
                {{ __('auth.login_invite_only') }}
            </p>
        </x-slot:footer>
    </x-auth.card>
</x-layouts.auth>
