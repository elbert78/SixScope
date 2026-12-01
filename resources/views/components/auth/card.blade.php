@props(['heading', 'subheading' => null])

<div class="mx-auto flex max-w-md flex-col py-6 sm:py-12">
    <div class="mb-6 text-center">
        <p class="text-2xl font-bold tracking-tight">Stock<span class="text-accent">Scope</span></p>
        <h1 class="mt-4 text-xl font-semibold text-white">{{ $heading }}</h1>
        @if ($subheading)
            <p class="mt-1 text-sm text-gray-400">{{ $subheading }}</p>
        @endif
    </div>

    <div class="rounded-2xl border border-navy-700 bg-navy-800 p-6 shadow-xl shadow-black/30 sm:p-8">
        @if (session('status'))
            <div class="mb-4 rounded-lg border border-positive/40 bg-positive/10 px-3 py-2 text-sm text-positive" role="status">{{ session('status') }}</div>
        @endif
        {{ $slot }}
    </div>

    @isset($footer)
        <p class="mt-5 text-center text-sm text-gray-400">{{ $footer }}</p>
    @endisset
</div>
