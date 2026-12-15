{{--
    Signed-in layout (NAV-1..6): fixed sidebar, top bar, card content area, footer.
    Pages pass `title` and optional `breadcrumbs` (a list of strings or [label, url] pairs).
--}}
@php
    use App\Support\Format;
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Facades\Route;

    $user = auth()->user();
    $pageTitle = $title ?? 'SixScope';
    $crumbs = $breadcrumbs ?? [];

    $visible = fn (array $items): array => array_values(array_filter(
        $items,
        fn (array $item): bool => Route::has($item['route']) && (! ($item['admin'] ?? false) || $user?->isAdmin()),
    ));

    $groups = collect(config('navigation.groups'))->map($visible)->filter();
    $footerItems = $visible(config('navigation.footer'));

    $latestQuote = \App\Models\Stock::max('as_of');
    $asOf = $latestQuote ? Carbon::parse($latestQuote) : null;
    $asOfLabel = null;
    if ($asOf) {
        $asOfLabel = $asOf->copy()->setTimezone(Format::DISPLAY_TIMEZONE)->isToday()
            ? Format::time($asOf)
            : Format::date($asOf->copy()->setTimezone(Format::DISPLAY_TIMEZONE)).' '.Format::time($asOf);
    }

    $locales = \App\Livewire\Settings::LOCALES;
    $currentLocale = Format::locale();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=1280">
    <title>{{ $pageTitle }} - SixScope</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-w-[1280px]">
    <div
        x-data="{
            collapsed: (() => { try { return localStorage.getItem('sixscope.sidebar') === 'collapsed'; } catch (e) { return false; } })(),
            toggle() {
                this.collapsed = ! this.collapsed;
                try { localStorage.setItem('sixscope.sidebar', this.collapsed ? 'collapsed' : 'expanded'); } catch (e) {}
            },
        }"
    >
        <aside
            data-sidebar
            class="fixed inset-y-0 left-0 z-30 flex flex-col border-r border-navy-700 bg-navy-950 transition-[width] duration-200"
            :class="collapsed ? 'w-[72px]' : 'w-[264px]'"
        >
            <div class="flex h-20 shrink-0 items-center border-b border-navy-700 px-4" :class="collapsed ? 'justify-center' : 'justify-between'">
                <a href="{{ route('home') }}" wire:navigate aria-label="SixScope" x-show="! collapsed">
                    <x-logo />
                </a>
                <button
                    type="button"
                    @click="toggle()"
                    class="rounded-xl p-2 text-muted transition hover:bg-navy-800 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-accent/60"
                    :aria-label="collapsed ? @js(__('nav.expand_sidebar')) : @js(__('nav.collapse_sidebar'))"
                    :aria-expanded="(! collapsed).toString()"
                >
                    <x-icon name="sidebar" class="size-6" />
                </button>
            </div>

            <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-5" aria-label="{{ __('nav.primary') }}">
                @foreach ($groups as $groupKey => $items)
                    <div class="space-y-1">
                        <p class="px-3 pb-1 text-xs font-medium text-subtle" x-show="! collapsed">{{ __('nav.groups.'.$groupKey) }}</p>
                        @unless ($loop->first)
                            <div class="mx-3 border-t border-navy-700" x-show="collapsed"></div>
                        @endunless
                        @foreach ($items as $item)
                            @php $active = request()->routeIs(...$item['active']); @endphp
                            <a
                                href="{{ route($item['route']) }}"
                                wire:navigate
                                title="{{ __('nav.items.'.$item['key']) }}"
                                data-nav="{{ $item['key'] }}"
                                @if ($active) aria-current="page" @endif
                                @class([
                                    'flex items-center gap-3 rounded-xl border px-3 py-2.5 text-sm font-medium transition',
                                    'border-navy-700 bg-navy-800 text-white' => $active,
                                    'border-transparent text-muted hover:bg-navy-800/60 hover:text-white' => ! $active,
                                ])
                                :class="collapsed && 'justify-center'"
                            >
                                <x-icon :name="$item['icon']" :class="$active ? 'size-5 shrink-0 text-accent' : 'size-5 shrink-0'" />
                                <span x-show="! collapsed" class="truncate">{{ __('nav.items.'.$item['key']) }}</span>
                            </a>
                        @endforeach
                    </div>
                @endforeach
            </nav>

            <div class="space-y-1 border-t border-navy-700 px-3 py-4">
                @foreach ($footerItems as $item)
                    @php $active = request()->routeIs(...$item['active']); @endphp
                    <a
                        href="{{ route($item['route']) }}"
                        wire:navigate
                        title="{{ __('nav.items.'.$item['key']) }}"
                        data-nav="{{ $item['key'] }}"
                        @if ($active) aria-current="page" @endif
                        @class([
                            'flex items-center gap-3 rounded-xl border px-3 py-2.5 text-sm font-medium transition',
                            'border-navy-700 bg-navy-800 text-white' => $active,
                            'border-transparent text-muted hover:bg-navy-800/60 hover:text-white' => ! $active,
                        ])
                        :class="collapsed && 'justify-center'"
                    >
                        <x-icon :name="$item['icon']" :class="$active ? 'size-5 shrink-0 text-accent' : 'size-5 shrink-0'" />
                        <span x-show="! collapsed" class="truncate">{{ __('nav.items.'.$item['key']) }}</span>
                    </a>
                @endforeach

                <div class="relative pt-2" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false" data-language-switcher>
                    <button
                        type="button"
                        @click="open = ! open"
                        class="flex w-full items-center gap-3 rounded-xl border border-navy-700 bg-navy-900 px-3 py-2.5 text-sm font-medium text-white transition hover:bg-navy-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent/60"
                        :class="collapsed && 'justify-center'"
                        aria-haspopup="true"
                        :aria-expanded="open.toString()"
                        title="{{ __('nav.language') }}"
                    >
                        <x-icon name="globe" class="size-5 shrink-0 text-muted" />
                        <span x-show="! collapsed" class="flex-1 truncate text-left">{{ __('nav.locale_name.'.$currentLocale) }}</span>
                        <span x-show="collapsed" class="text-xs font-semibold uppercase">{{ $currentLocale }}</span>
                        <x-icon name="chevron-down" class="size-4 shrink-0 text-muted" x-show="! collapsed" />
                    </button>
                    <div x-show="open" x-cloak class="absolute bottom-full left-0 z-40 mb-2 w-44 rounded-xl border border-navy-700 bg-navy-900 p-1 shadow-xl shadow-black/40">
                        @foreach ($locales as $code)
                            <form method="POST" action="{{ route('locale.update') }}">
                                @csrf
                                <input type="hidden" name="locale" value="{{ $code }}">
                                <button type="submit" @class([
                                    'flex w-full items-center justify-between gap-2 rounded-lg px-3 py-2 text-left text-sm transition hover:bg-navy-800',
                                    'text-accent' => $code === $currentLocale,
                                    'text-white' => $code !== $currentLocale,
                                ]) lang="{{ $code }}" data-locale="{{ $code }}">
                                    <span>{{ __('nav.locale_name.'.$code) }}</span>
                                    <span class="text-xs font-semibold uppercase">{{ $code }}</span>
                                </button>
                            </form>
                        @endforeach
                    </div>
                </div>
            </div>
        </aside>

        <div class="flex min-h-screen flex-col transition-[padding] duration-200" :class="collapsed ? 'pl-[72px]' : 'pl-[264px]'">
            <header class="sticky top-0 z-20 flex h-20 items-center gap-6 border-b border-navy-700 bg-navy-950/95 px-8 backdrop-blur">
                <div class="min-w-0 flex-1">
                    <h1 class="truncate text-base font-semibold text-white" data-page-title>{{ $pageTitle }}</h1>
                    @if ($crumbs !== [])
                        <nav aria-label="{{ __('nav.breadcrumb') }}" class="mt-0.5">
                            <ol class="flex items-center gap-1.5 text-xs text-subtle">
                                @foreach ($crumbs as $crumb)
                                    @php [$crumbLabel, $crumbUrl] = is_array($crumb) ? [$crumb[0], $crumb[1] ?? null] : [$crumb, null]; @endphp
                                    @unless ($loop->first)
                                        <li aria-hidden="true"><x-icon name="chevron-right" class="size-3" /></li>
                                    @endunless
                                    <li @if ($loop->last) aria-current="page" @endif>
                                        @if ($crumbUrl && ! $loop->last)
                                            <a href="{{ $crumbUrl }}" wire:navigate class="hover:text-white">{{ $crumbLabel }}</a>
                                        @else
                                            {{ $crumbLabel }}
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        </nav>
                    @endif
                </div>

                <div class="w-80 shrink-0">
                    <livewire:global-search />
                </div>

                {{-- Phase 4 hook: the alert bell with an unread count renders once the `alerts` route exists. --}}
                @if (Route::has('alerts'))
                    <a href="{{ route('alerts') }}" wire:navigate data-alert-bell class="relative rounded-full border border-navy-700 bg-navy-900 p-2.5 text-muted transition hover:text-white" aria-label="{{ __('nav.items.alerts') }}">
                        <x-icon name="bell" />
                    </a>
                @endif

                <div class="relative border-l border-navy-700 pl-6" x-data="{ menu: false }" @click.outside="menu = false" @keydown.escape="menu = false" data-user-menu>
                    <button type="button" @click="menu = ! menu" class="flex items-center gap-3 rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-accent/60" aria-haspopup="true" :aria-expanded="menu.toString()">
                        <span class="text-right">
                            <span class="block text-sm font-semibold leading-tight text-white">{{ $user->name }}</span>
                            <span class="block text-xs font-medium leading-tight text-accent" data-user-role>{{ __('admin.role_'.$user->role->value) }}</span>
                        </span>
                        <span class="flex size-10 items-center justify-center rounded-full bg-accent text-sm font-bold text-navy-950" aria-hidden="true">{{ \Illuminate\Support\Str::of($user->name)->substr(0, 1)->upper() }}</span>
                    </button>
                    <div x-show="menu" x-cloak class="absolute right-0 z-40 mt-3 w-48 rounded-xl border border-navy-700 bg-navy-900 p-1 shadow-xl shadow-black/40">
                        <a href="{{ route('settings') }}" wire:navigate class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-white hover:bg-navy-800">
                            <x-icon name="cog" class="size-4 text-muted" />{{ __('nav.items.settings') }}
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-white hover:bg-navy-800">
                                <x-icon name="logout" class="size-4 text-muted" />{{ __('nav.logout') }}
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <main class="flex-1 px-8 py-8">
                @if (session('status'))
                    <div class="alert-success mb-6" role="status">{{ session('status') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert-error mb-6" role="alert">{{ session('error') }}</div>
                @endif

                {{ $slot }}
            </main>

            <footer class="flex items-center justify-between gap-4 border-t border-navy-700 px-8 py-4 text-xs text-subtle" data-footer>
                <p>{{ __('nav.disclaimer') }}</p>
                @if ($asOfLabel)
                    <p data-as-of>{{ __('nav.as_of', ['time' => $asOfLabel]) }}</p>
                @endif
            </footer>
        </div>
    </div>
</body>
</html>
