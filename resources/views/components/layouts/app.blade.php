@php
    $links = [
        ['Home', route('home'), request()->routeIs('home')],
        ['Screener', route('screener'), request()->routeIs('screener')],
        ['Compare', route('compare'), request()->routeIs('compare')],
        ['Watchlist', route('watchlist'), request()->routeIs('watchlist')],
    ];
    $dataDate = \App\Models\Stock::max('data_date');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'StockScope' }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col">
    <header class="border-b border-navy-700 bg-navy-800" x-data="{ open: false }">
        <nav class="mx-auto flex max-w-7xl items-center gap-4 px-4 py-3 sm:px-6">
            <a href="{{ route('home') }}" wire:navigate class="text-lg font-bold tracking-tight">
                Stock<span class="text-accent">Scope</span>
            </a>

            <div class="hidden items-center gap-1 md:flex">
                @foreach ($links as [$label, $url, $active])
                    <a href="{{ $url }}" wire:navigate @class([
                        'rounded-md px-3 py-2 text-sm font-medium transition',
                        'bg-navy-700 text-white' => $active,
                        'text-gray-400 hover:bg-navy-700 hover:text-white' => ! $active,
                    ])>{{ $label }}</a>
                @endforeach
            </div>

            <div class="ml-auto hidden w-64 md:block">
                <livewire:global-search />
            </div>

            <div class="hidden items-center gap-2 md:flex">
                @auth
                    <div class="relative" x-data="{ menu: false }" @click.outside="menu = false">
                        <button type="button" @click="menu = ! menu" class="rounded-md px-3 py-2 text-sm font-medium text-gray-300 hover:bg-navy-700 hover:text-white">
                            {{ auth()->user()->name }}
                        </button>
                        <div x-show="menu" x-cloak class="absolute right-0 z-30 mt-1 w-40 rounded-lg border border-navy-600 bg-navy-800 py-1 shadow-lg">
                            <a href="{{ route('profile') }}" wire:navigate class="block px-4 py-2 text-sm text-gray-300 hover:bg-navy-700 hover:text-white">Profile</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="block w-full px-4 py-2 text-left text-sm text-gray-300 hover:bg-navy-700 hover:text-white">Logout</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="rounded-md px-3 py-2 text-sm font-medium text-gray-300 hover:bg-navy-700 hover:text-white">Login</a>
                    <a href="{{ route('register') }}" class="btn">Register</a>
                @endauth
            </div>

            <button type="button" class="ml-auto rounded-md p-2 text-gray-300 hover:bg-navy-700 md:hidden" @click="open = ! open" aria-label="Toggle menu">
                <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </nav>

        <div x-show="open" x-cloak class="space-y-1 border-t border-navy-700 px-4 py-3 md:hidden">
            <div class="mb-3"><livewire:global-search /></div>
            @foreach ($links as [$label, $url, $active])
                <a href="{{ $url }}" wire:navigate @class([
                    'block rounded-md px-3 py-2 text-sm font-medium',
                    'bg-navy-700 text-white' => $active,
                    'text-gray-400 hover:bg-navy-700 hover:text-white' => ! $active,
                ])>{{ $label }}</a>
            @endforeach
            @auth
                <a href="{{ route('profile') }}" wire:navigate class="block rounded-md px-3 py-2 text-sm font-medium text-gray-400 hover:bg-navy-700 hover:text-white">Profile ({{ auth()->user()->name }})</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="block w-full rounded-md px-3 py-2 text-left text-sm font-medium text-gray-400 hover:bg-navy-700 hover:text-white">Logout</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="block rounded-md px-3 py-2 text-sm font-medium text-gray-400 hover:bg-navy-700 hover:text-white">Login</a>
                <a href="{{ route('register') }}" class="block rounded-md px-3 py-2 text-sm font-medium text-gray-400 hover:bg-navy-700 hover:text-white">Register</a>
            @endauth
        </div>
    </header>

    <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6">
        @if (session('status'))
            <div class="mb-4 rounded-lg border border-positive/40 bg-positive/10 px-4 py-3 text-sm text-positive" role="status">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="mb-4 rounded-lg border border-negative/40 bg-negative/10 px-4 py-3 text-sm text-negative" role="alert">{{ session('error') }}</div>
        @endif

        {{ $slot }}
    </main>

    <footer class="border-t border-navy-700 bg-navy-800 py-4 text-center text-xs text-gray-400">
        <p>For research purposes only. Not investment advice.</p>
        <p class="mt-1">Data as of {{ $dataDate ? \Illuminate\Support\Carbon::parse($dataDate)->format('j M Y') : 'N/A' }}</p>
    </footer>
</body>
</html>
