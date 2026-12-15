@props(['heading', 'subheading' => null])

<div class="flex flex-col">
    <div class="mb-6 text-center">
        <x-logo class="justify-center" />
        <h1 class="mt-6 text-xl font-semibold text-white">{{ $heading }}</h1>
        @if ($subheading)
            <p class="mt-1 text-sm text-muted">{{ $subheading }}</p>
        @endif
    </div>

    <x-card class="!p-6 shadow-xl shadow-black/30 sm:!p-8">
        @if (session('status'))
            <div class="alert-success mb-4 !px-3 !py-2" role="status">{{ session('status') }}</div>
        @endif
        {{ $slot }}
    </x-card>

    @isset($footer)
        <p class="mt-5 text-center text-sm text-muted">{{ $footer }}</p>
    @endisset
</div>
