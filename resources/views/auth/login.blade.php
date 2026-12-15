<x-layouts.auth :title="__('auth.login.title')">
    <x-auth.card :heading="__('auth.login.heading')" :subheading="__('auth.login.subheading')">
        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf
            <x-auth.field name="email" :label="__('auth.login.email')" type="email" required autofocus autocomplete="email" />
            <x-auth.field name="password" :label="__('auth.login.password')" type="password" required autocomplete="current-password" />
            <div class="flex items-center justify-between text-sm">
                <label class="flex items-center gap-2 text-muted">
                    <input type="checkbox" name="remember" value="1" class="rounded border-line-strong bg-navy-950 text-accent focus:ring-accent">
                    {{ __('auth.login.remember') }}
                </label>
                <a class="text-accent hover:underline" href="{{ route('password.request') }}">{{ __('auth.login.forgot') }}</a>
            </div>
            <button type="submit" class="btn w-full">{{ __('auth.login.submit') }}</button>
        </form>
        <x-slot:footer>{{ __('auth.login_invite_only') }}</x-slot:footer>
    </x-auth.card>
</x-layouts.auth>
