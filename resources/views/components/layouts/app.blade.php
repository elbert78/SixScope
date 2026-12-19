{{--
    Signed-in layout (NAV-1..6): a full-height sticky sidebar beside the main content panel
    (header, main, footer).

    Title convention: header line one = the workspace SECTION of the active sidebar item (nav.sections.*: Dashboard,
    Research, My workspace, Market information, Account, Administration); line two = the current destination. The page
    body owns the single h1 (<x-page-heading>).
    - Sidebar routes: line two is the sidebar item's label (e.g. Research / Screener); for Admin it is the page's last
      breadcrumb (Users / Universe / Sync status). Breadcrumbs passed by the page are otherwise ignored.
    - Routes outside the sidebar (stock detail): line one is `title`; line two is the page's breadcrumbs without a leading
      nav-group label (e.g. "Screener › BBCA").

    Layout data pages may pass via ->layout('components.layouts.app', [...]):
      title        string   <title> (and header line one for routes outside the sidebar). Default 'SixScope'.
      section      ?string  Overrides the header section name. Default: derived from the active sidebar item.
      breadcrumbs  array    List of strings or [label, url] pairs (header line 2). Default [].
      subtitle     ?string  Short muted line after the breadcrumbs. Default null.
      badge        ?string  Real contextual badge beside the title (e.g. 'LQ45', a count). Default null.
      badgeTone    string   x-badge tone for the badge. Default 'accent'.
      icon         ?string  x-icon name for the 40px header tile. Default: the active sidebar item's icon.
      initials     ?string  Text for the header tile instead of an icon (e.g. a ticker); cut to 2 characters. Default null.

    When the page renders <x-page-heading> (an h1), the header title is demoted from h1 so there is one h1.
--}}
@php
    use App\Support\Format;
    use Illuminate\Support\Facades\Route;

    $user = auth()->user();
    $pageTitle = $title ?? 'SixScope';
    $crumbs = $breadcrumbs ?? [];
    $headerSubtitle = $subtitle ?? null;
    $headerBadge = $badge ?? null;
    $headerBadgeTone = $badgeTone ?? 'accent';
    $headerInitials = filled($initials ?? null) ? \Illuminate\Support\Str::substr((string) $initials, 0, 2) : null;

    $visible = fn (array $items): array => array_values(array_filter(
        $items,
        fn (array $item): bool => Route::has($item['route']) && (! ($item['admin'] ?? false) || $user?->isAdmin()),
    ));

    $groups = collect(config('navigation.groups'))->map($visible)->filter();
    $footerItems = $visible(config('navigation.footer'));

    // The active sidebar item and its group ('footer' for Settings / Admin) drive the header section and first breadcrumb.
    $activeGroup = null;
    $activeItem = null;
    foreach ([...config('navigation.groups'), 'footer' => config('navigation.footer')] as $navGroup => $navItems) {
        foreach ($navItems as $navItem) {
            if (request()->routeIs(...$navItem['active'])) {
                [$activeGroup, $activeItem] = [$navGroup, $navItem];
                break 2;
            }
        }
    }
    $sectionKey = match (true) {
        $activeItem === null => null,
        $activeItem['key'] === 'overview' => 'dashboard',
        $activeItem['key'] === 'admin' => 'admin',
        $activeGroup === 'footer' => 'account',
        default => $activeGroup,
    };
    $headerSection = $section ?? ($sectionKey ? __('nav.sections.'.$sectionKey) : $pageTitle);
    $labelOf = fn ($crumb): string => (string) (is_array($crumb) ? $crumb[0] : $crumb);
    if ($activeItem !== null) {
        $crumbs = $activeItem['key'] === 'admin'
            ? [$crumbs !== [] ? $labelOf(end($crumbs)) : $pageTitle]
            : [__('nav.items.'.$activeItem['key'])];
    } else {
        $groupLabels = collect(array_keys(config('navigation.groups')))->map(fn (string $group): string => __('nav.groups.'.$group))->all();
        while (count($crumbs) > 1 && ! is_array($crumbs[0]) && in_array($labelOf($crumbs[0]), $groupLabels, true)) {
            array_shift($crumbs);
        }
    }
    $headerIcon = $icon ?? ($activeItem['icon'] ?? 'presentation-chart');

    $unreadAlerts = Route::has('alerts') && $user ? $user->unreadNotifications()->count() : 0;

    $latestQuote = \App\Models\Stock::max('as_of');
    $asOfLabel = Format::asOf($latestQuote);
    $marketOpen = app(\App\Services\MarketData\TradingCalendar::class)->isSessionOpen(now());

    $locales = \App\Livewire\Settings::LOCALES;
    $currentLocale = Format::locale();

    $hasPageHeading = str_contains((string) $slot, 'data-page-heading');
    $titleTag = $hasPageHeading ? 'p' : 'h1';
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
            searchOpen: false,
            toggle() {
                this.collapsed = ! this.collapsed;
                this.searchOpen = false;
                try { localStorage.setItem('sixscope.sidebar', this.collapsed ? 'collapsed' : 'expanded'); } catch (e) {}
            },
            openSearch() {
                this.searchOpen = true;
                this.$nextTick(() => this.$refs.search.querySelector('input')?.focus());
            },
        }"
    >
        <div class="flex min-h-dvh">
            <aside
                data-sidebar
                class="shell-sidebar sticky top-0 z-30 flex h-dvh shrink-0 flex-col self-start px-2 pb-2 transition-[width] duration-200"
                :class="collapsed ? 'w-[72px]' : 'w-[244px] min-[1440px]:w-[264px]'"
            >
                {{-- Brand --}}
                <div class="flex h-[72px] shrink-0 items-center gap-3 px-2" :class="collapsed ? 'justify-center' : 'justify-between'">
                    <a href="{{ route('home') }}" wire:navigate aria-label="SixScope" class="flex min-w-0 items-center gap-3 rounded-control focus-ring" x-show="! collapsed">
                        <span class="icon-tile icon-tile-lg icon-tile-neutral">
                            <x-logo :wordmark="false" class="[&_svg]:size-7" />
                        </span>
                        <span class="min-w-0 leading-tight">
                            <span class="block truncate text-[15px] font-semibold tracking-[-0.01em] text-primary">SixScope</span>
                            <span class="block truncate text-[13px] text-muted">{{ __('nav.brand_subtitle') }}</span>
                        </span>
                    </a>
                    <button
                        type="button"
                        @click="toggle()"
                        class="btn-ghost !h-9 !px-2"
                        :aria-label="collapsed ? @js(__('nav.expand_sidebar')) : @js(__('nav.collapse_sidebar'))"
                        :aria-expanded="(! collapsed).toString()"
                    >
                        <x-icon name="sidebar" class="size-5" />
                    </button>
                </div>

                {{-- Global search: inline when expanded; an icon that opens the same component as a popover when collapsed. --}}
                <div class="relative shrink-0 px-2 pb-2" @keydown.escape="if (searchOpen) { searchOpen = false; $refs.searchTrigger.focus(); }" @click.outside="searchOpen = false">
                    <button
                        type="button"
                        x-ref="searchTrigger"
                        x-show="collapsed"
                        x-cloak
                        @click="searchOpen ? searchOpen = false : openSearch()"
                        class="btn-icon mx-auto flex !size-[38px]"
                        aria-label="{{ __('common.search_label') }}"
                        aria-haspopup="true"
                        :aria-expanded="searchOpen.toString()"
                    >
                        <x-icon name="search" class="size-4" />
                    </button>
                    <div
                        x-ref="search"
                        x-show="! collapsed || searchOpen"
                        :class="collapsed && 'dropdown absolute left-full top-0 ml-3 w-80 !p-2'"
                        data-sidebar-search
                    >
                        <livewire:global-search />
                    </div>
                </div>

                {{-- Groups --}}
                <nav class="flex-1 space-y-5 overflow-y-auto px-2 pt-3 pb-4" aria-label="{{ __('nav.primary') }}">
                    @foreach ($groups as $groupKey => $items)
                        <div class="space-y-1">
                            <p class="px-2.5 pb-1.5 text-xs font-medium text-subtle" x-show="! collapsed">{{ __('nav.groups.'.$groupKey) }}</p>
                            @unless ($loop->first)
                                <div class="mx-3 mb-2 border-t border-line" x-show="collapsed" x-cloak></div>
                            @endunless
                            @foreach ($items as $item)
                                @php
                                    $active = request()->routeIs(...$item['active']);
                                    $count = $item['key'] === 'alerts' ? $unreadAlerts : 0;
                                @endphp
                                <a
                                    href="{{ route($item['route']) }}"
                                    wire:navigate
                                    title="{{ __('nav.items.'.$item['key']) }}"
                                    data-nav="{{ $item['key'] }}"
                                    @if ($active) aria-current="page" @endif
                                    @class(['nav-row relative', 'nav-row-active' => $active])
                                    :class="collapsed && 'justify-center'"
                                >
                                    <x-icon :name="$item['icon']" @class(['size-[18px] shrink-0', 'text-accent' => $active]) />
                                    <span x-show="! collapsed" class="flex-1 truncate">{{ __('nav.items.'.$item['key']) }}</span>
                                    @if ($count > 0)
                                        <span class="count-badge" x-show="! collapsed" data-nav-count>
                                            <span class="glow-dot" aria-hidden="true"></span>{{ $count > 99 ? '99+' : $count }}
                                            <span class="sr-only">{{ __('nav.unread') }}</span>
                                        </span>
                                        <span class="glow-dot absolute top-2 right-3 text-accent" x-show="collapsed" x-cloak aria-hidden="true"></span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    @endforeach
                </nav>

                {{-- Market status, settings, admin, language --}}
                <div class="shrink-0 space-y-1 border-t border-line px-2 pt-3 pb-1">
                    <div
                        class="mb-2 rounded-xl border border-line bg-navy-900/70 px-3 py-2.5"
                        :class="collapsed && '!px-0 flex justify-center'"
                        data-market-status
                        title="{{ $marketOpen ? __('nav.market_open') : __('nav.market_closed') }}"
                    >
                        <div class="flex items-center gap-2 text-xs font-medium" :class="collapsed && 'justify-center'">
                            <span @class(['glow-dot', 'text-accent' => $marketOpen, 'text-subtle' => ! $marketOpen]) aria-hidden="true"></span>
                            <span x-show="! collapsed" @class(['text-primary' => $marketOpen, 'text-muted' => ! $marketOpen])>{{ $marketOpen ? __('nav.market_open') : __('nav.market_closed') }}</span>
                        </div>
                        @if ($asOfLabel)
                            <p class="mt-1 text-xs text-subtle tabular-nums" x-show="! collapsed">{{ __('nav.last_quote', ['time' => $asOfLabel]) }}</p>
                        @endif
                    </div>

                    @foreach ($footerItems as $item)
                        @php $active = request()->routeIs(...$item['active']); @endphp
                        <a
                            href="{{ route($item['route']) }}"
                            wire:navigate
                            title="{{ __('nav.items.'.$item['key']) }}"
                            data-nav="{{ $item['key'] }}"
                            @if ($active) aria-current="page" @endif
                            @class(['nav-row', 'nav-row-active' => $active])
                            :class="collapsed && 'justify-center'"
                        >
                            <x-icon :name="$item['icon']" @class(['size-[18px] shrink-0', 'text-accent' => $active]) />
                            <span x-show="! collapsed" class="truncate">{{ __('nav.items.'.$item['key']) }}</span>
                        </a>
                    @endforeach

                    <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false" data-language-switcher>
                        <button
                            type="button"
                            @click="open = ! open"
                            class="nav-row w-full"
                            :class="collapsed && 'justify-center'"
                            aria-haspopup="true"
                            :aria-expanded="open.toString()"
                            title="{{ __('nav.language') }}"
                        >
                            <x-icon name="globe" class="size-[18px] shrink-0" />
                            <span x-show="! collapsed" class="flex-1 truncate text-left">{{ __('nav.locale_name.'.$currentLocale) }}</span>
                            <span x-show="! collapsed" class="text-xs font-semibold text-subtle uppercase">{{ $currentLocale }}</span>
                            <x-icon name="chevron-up-down" class="size-4 shrink-0 text-subtle" x-show="! collapsed" />
                        </button>
                        <div x-show="open" x-cloak class="dropdown absolute bottom-full left-0 z-40 mb-2 w-52">
                            @foreach ($locales as $code)
                                <form method="POST" action="{{ route('locale.update') }}">
                                    @csrf
                                    <input type="hidden" name="locale" value="{{ $code }}">
                                    <button type="submit" @class([
                                        'dropdown-item justify-between',
                                        '!text-accent' => $code === $currentLocale,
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

            <div class="shell-panel flex min-w-0 flex-1 flex-col rounded-none border-0 border-l">
                <header class="flex min-h-[84px] items-center gap-4 border-b border-line px-6 py-3">
                    <span class="icon-tile icon-tile-lg icon-tile-neutral" aria-hidden="true" data-header-tile>
                        @if ($headerInitials)
                            <span class="text-[13px] text-primary">{{ $headerInitials }}</span>
                        @else
                            <x-icon :name="$headerIcon" class="size-5" />
                        @endif
                    </span>

                    <div class="min-w-0 flex-1">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <{{ $titleTag }} class="truncate text-xl leading-[26px] font-semibold tracking-[-0.02em] text-primary" data-page-title @if ($sectionKey) data-section="{{ $sectionKey }}" @endif>{{ $headerSection }}</{{ $titleTag }}>
                            @if (filled($headerBadge))
                                <x-badge :tone="$headerBadgeTone" dot data-header-badge>{{ $headerBadge }}</x-badge>
                            @endif
                        </div>
                        @if ($crumbs !== [] || $headerSubtitle)
                            <div class="mt-0.5 flex min-w-0 items-center gap-2 text-[13px] text-subtle">
                                @if ($crumbs !== [])
                                    <nav aria-label="{{ __('nav.breadcrumb') }}" class="min-w-0">
                                        <ol class="flex items-center gap-1.5">
                                            @foreach ($crumbs as $crumb)
                                                @php [$crumbLabel, $crumbUrl] = is_array($crumb) ? [$crumb[0], $crumb[1] ?? null] : [$crumb, null]; @endphp
                                                @unless ($loop->first)
                                                    <li aria-hidden="true"><x-icon name="chevron-right" class="size-3" /></li>
                                                @endunless
                                                <li @if ($loop->last) aria-current="page" class="truncate text-muted" @endif>
                                                    @if ($crumbUrl && ! $loop->last)
                                                        <a href="{{ $crumbUrl }}" wire:navigate class="focus-ring rounded-sm hover:text-primary">{{ $crumbLabel }}</a>
                                                    @else
                                                        {{ $crumbLabel }}
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ol>
                                    </nav>
                                @endif
                                @if ($headerSubtitle)
                                    @if ($crumbs !== [])
                                        <span aria-hidden="true">·</span>
                                    @endif
                                    <p class="truncate" data-page-subtitle>{{ $headerSubtitle }}</p>
                                @endif
                            </div>
                        @endif
                    </div>

                    @if (Route::has('alerts'))
                        <livewire:notification-bell />
                    @endif

                    <div class="h-8 w-px bg-line" aria-hidden="true"></div>

                    <div class="relative" x-data="{ menu: false }" @click.outside="menu = false" @keydown.escape="menu = false" data-user-menu>
                        <button type="button" @click="menu = ! menu" class="flex items-center gap-3 rounded-control py-1 pr-1 pl-2 transition hover:bg-hover/60 focus-ring" aria-haspopup="true" :aria-expanded="menu.toString()">
                            <span class="flex size-9 items-center justify-center rounded-full border border-line-strong bg-raised text-sm font-semibold text-primary" aria-hidden="true">{{ \Illuminate\Support\Str::of($user->name)->substr(0, 1)->upper() }}</span>
                            <span class="text-left">
                                <span class="block max-w-40 truncate text-sm leading-tight font-semibold text-primary">{{ $user->name }}</span>
                                <span class="block text-xs leading-tight font-medium text-subtle" data-user-role>{{ __('admin.role_'.$user->role->value) }}</span>
                            </span>
                            <x-icon name="chevron-down" class="size-4 text-subtle" />
                        </button>
                        <div x-show="menu" x-cloak class="dropdown absolute right-0 z-40 mt-2 w-52">
                            <a href="{{ route('settings') }}" wire:navigate class="dropdown-item">
                                <x-icon name="cog" class="size-4 text-muted" />{{ __('nav.items.settings') }}
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item">
                                    <x-icon name="logout" class="size-4 text-muted" />{{ __('nav.logout') }}
                                </button>
                            </form>
                        </div>
                    </div>
                </header>

                <main class="flex-1 p-6">
                    @if (session('status'))
                        <div class="alert-success mb-6" role="status"><x-icon name="check-circle" class="size-5 shrink-0" />{{ session('status') }}</div>
                    @endif
                    @if (session('error'))
                        <div class="alert-error mb-6" role="alert"><x-icon name="exclamation-circle" class="size-5 shrink-0" />{{ session('error') }}</div>
                    @endif

                    {{ $slot }}
                </main>

                <footer class="flex min-h-12 items-center justify-between gap-4 border-t border-line px-6 py-3 text-xs text-subtle" data-footer>
                    <p>{{ __('nav.disclaimer') }}</p>
                    @if ($asOfLabel)
                        <p class="tabular-nums" data-as-of>{{ __('nav.as_of', ['time' => $asOfLabel]) }}</p>
                    @endif
                </footer>
            </div>
        </div>
    </div>
</body>
</html>
