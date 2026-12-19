@use('App\Support\Format')
@use('App\Support\RatioCatalog')
@use('App\Livewire\Screener')
@php
    $numericColumns = fn (string $col): bool => ! in_array($col, ['ticker', 'name', 'sector', 'industry'], true);
    $columnTitle = fn (string $col): string => match ($col) {
        'ticker', 'name', 'sector', 'industry', 'price' => __('screener.columns.'.$col),
        'price_change_percent' => __('screener.columns.change'),
        default => RatioCatalog::label($col),
    };
    $moreKeys = array_values(array_diff(Screener::indicators(), Screener::PRIMARY_INDICATORS));
    $moreActiveCount = collect($moreKeys)->filter(fn ($key) => ($filters[$key.'_min'] ?? '') !== '' || ($filters[$key.'_max'] ?? '') !== '')->count();
    $moreActive = $moreActiveCount > 0;
@endphp
<div>
    <x-page-heading :title="__('screener.heading')" :subtitle="__('screener.subtitle')" />

    <x-card class="mb-5" x-data="{ more: {{ $moreActive ? 'true' : 'false' }}, cols: false }" data-filter-card>
        <div class="grid grid-cols-12 gap-x-4 gap-y-4">
            <div class="col-span-4">
                <label for="search" class="label">{{ __('screener.search') }}</label>
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-subtle" />
                    <input id="search" type="search" class="input pl-9" placeholder="{{ __('screener.search_placeholder') }}" wire:model.live.debounce.300ms="search">
                </div>
            </div>
            <div class="col-span-3">
                <label for="filter-sector" class="label">{{ __('screener.sector') }}</label>
                <select id="filter-sector" class="input" wire:model.live="filters.sector">
                    <option value="">{{ __('screener.all_sectors') }}</option>
                    @foreach ($sectors as $sector)
                        <option value="{{ $sector }}">{{ $sector }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-3">
                <label for="filter-industry" class="label">{{ __('screener.industry') }}</label>
                <select id="filter-industry" class="input" wire:model.live="filters.industry">
                    <option value="">{{ __('screener.all_industries') }}</option>
                    @foreach ($industries as $industry)
                        <option value="{{ $industry }}">{{ $industry }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-2">
                <span class="label" aria-hidden="true">{{ __('screener.index') }}</span>
                <label @class([
                    'flex h-10 cursor-pointer items-center gap-2.5 rounded-control border px-3 text-sm transition',
                    'border-accent/50 bg-accent/10 text-primary' => ($filters['lq45'] ?? '') === '1',
                    'border-control/70 bg-field text-muted hover:text-primary' => ($filters['lq45'] ?? '') !== '1',
                ])>
                    <input type="checkbox" class="size-4 accent-accent" wire:model.live="filters.lq45" @checked(($filters['lq45'] ?? '') === '1')>
                    <span class="truncate" title="{{ __('screener.lq45_only') }}">{{ __('screener.lq45_short') }}</span>
                </label>
            </div>

            @foreach (Screener::PRIMARY_INDICATORS as $key)
                <div class="col-span-3">
                    @include('livewire.partials.screener-filter', ['key' => $key])
                </div>
            @endforeach
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-line pt-4">
            <button type="button" class="btn-secondary btn-sm" @click="more = ! more; cols = false" :aria-expanded="more" aria-controls="screener-more-filters">
                <x-icon name="adjustments" class="size-4" />
                {{ __('screener.more_filters') }}
                @if ($moreActiveCount > 0)
                    <span class="count-badge">{{ $moreActiveCount }}</span>
                @endif
                <x-icon name="chevron-down" class="size-3.5 text-subtle transition" ::class="more && 'rotate-180'" />
            </button>
            <button type="button" class="btn-secondary btn-sm" @click="cols = ! cols; more = false" :aria-expanded="cols" aria-controls="screener-columns">
                <x-icon name="list" class="size-4" />
                {{ __('screener.columns_button') }}
                <span class="text-subtle tabular-nums">{{ count($columns) }}</span>
                <x-icon name="chevron-down" class="size-3.5 text-subtle transition" ::class="cols && 'rotate-180'" />
            </button>
            <button type="button" class="btn-ghost btn-sm" wire:click="resetFilters">
                <x-icon name="arrow-path" class="size-4" />
                {{ __('screener.reset_filters') }}
            </button>

            @auth
                <div class="relative ml-auto" x-data="{ saved: false }" @click.outside="saved = false" @keydown.escape.window="saved = false" data-saved-screens>
                    <button type="button" class="btn-secondary btn-sm" @click="saved = ! saved" :aria-expanded="saved" aria-controls="screener-saved-screens">
                        <x-icon name="bookmark" class="size-4" />
                        {{ __('screener.saved_screens') }}
                        @if ($savedScreens->isNotEmpty())
                            <span class="count-badge">{{ $savedScreens->count() }}</span>
                        @endif
                        <x-icon name="chevron-down" class="size-3.5 text-subtle transition" ::class="saved && 'rotate-180'" />
                    </button>

                    <div id="screener-saved-screens" x-show="saved" x-cloak x-transition.opacity.duration.100ms class="dropdown absolute right-0 z-30 mt-2 w-[340px] p-3">
                        <p class="label px-1">{{ __('screener.my_screens') }}</p>
                        <div class="-mx-1 max-h-60 overflow-y-auto">
                            @forelse ($savedScreens as $screen)
                                <div class="flex items-center gap-1 rounded-lg pr-1 hover:bg-hover" wire:key="screen-{{ $screen->id }}">
                                    <button type="button" class="flex min-h-9 min-w-0 flex-1 items-center gap-2 px-2 text-left text-sm text-primary focus:outline-none focus-visible:text-accent" wire:click="loadScreen({{ $screen->id }})" @click="saved = false">
                                        <x-icon name="bookmark" class="size-4 shrink-0 text-accent" />
                                        <span class="truncate">{{ $screen->name }}</span>
                                    </button>
                                    <button type="button" class="rounded-md px-2 py-1 text-xs text-subtle transition hover:bg-negative/10 hover:text-negative" wire:click="deleteScreen({{ $screen->id }})" wire:confirm="{{ __('screener.delete_confirm') }}" aria-label="{{ __('screener.delete_named', ['name' => $screen->name]) }}">{{ __('screener.delete') }}</button>
                                </div>
                            @empty
                                <p class="px-2 py-2 text-sm text-muted">{{ __('screener.no_saved_screens') }}</p>
                            @endforelse
                        </div>

                        <div class="mt-3 border-t border-line pt-3">
                            <label for="saveName" class="label px-1">{{ __('screener.save_this_screen') }}</label>
                            <form wire:submit="saveScreen" class="flex gap-2">
                                <input id="saveName" type="text" class="input h-9" maxlength="60" placeholder="{{ __('screener.screen_name') }}" wire:model="saveName">
                                <button type="submit" class="btn h-9 shrink-0">{{ $confirmingOverwrite ? __('screener.overwrite') : __('screener.save_screen') }}</button>
                            </form>
                            @error('saveName') <p class="mt-1.5 px-1 text-xs text-negative">{{ $message }}</p> @enderror
                            @if ($confirmingOverwrite)
                                <p class="mt-1.5 px-1 text-xs text-warning">
                                    {{ __('screener.overwrite_warning', ['name' => $saveName]) }}
                                    <button type="button" class="underline" wire:click="cancelOverwrite">{{ __('common.cancel') }}</button>
                                </p>
                            @endif
                        </div>
                    </div>
                </div>
            @endauth
        </div>

        <div id="screener-more-filters" x-show="more" x-cloak class="mt-4 rounded-xl border border-line bg-navy-950/40 p-4" data-more-filters>
            <p class="mb-3 text-xs font-medium text-subtle">{{ __('screener.more_filters') }}</p>
            <div class="grid grid-cols-4 gap-4">
                @foreach ($moreKeys as $key)
                    @include('livewire.partials.screener-filter', ['key' => $key])
                @endforeach
            </div>
        </div>

        <div id="screener-columns" x-show="cols" x-cloak class="mt-4 rounded-xl border border-line bg-navy-950/40 p-4" data-column-picker>
            <p class="mb-3 text-xs font-medium text-subtle">{{ __('screener.choose_columns') }}</p>
            <div class="grid grid-cols-5 gap-x-4 gap-y-2.5">
                @foreach (array_values(array_diff(Screener::availableColumns(), ['ticker'])) as $col)
                    <label class="flex min-w-0 cursor-pointer items-center gap-2 text-sm text-muted hover:text-primary" wire:key="col-{{ $col }}">
                        <input type="checkbox" class="size-4 shrink-0 accent-accent" wire:model.live="columns" value="{{ $col }}">
                        <span class="truncate">{{ $columnTitle($col) }}</span>
                    </label>
                @endforeach
            </div>
        </div>
    </x-card>

    @if ($stocks->isEmpty())
        <x-empty-state icon="funnel" :title="__('screener.no_matches')">
            <p aria-live="polite">{{ trans_choice('screener.found', $stocks->total(), ['count' => Format::number((float) $stocks->total())]) }}</p>
            <x-slot:action>
                <button type="button" class="btn-secondary" wire:click="resetFilters">{{ __('screener.reset_filters') }}</button>
            </x-slot:action>
        </x-empty-state>
    @else
        <x-card flush data-results>
            <div class="flex items-center justify-between gap-4 px-5 py-4">
                <div class="flex items-center gap-3">
                    <h2 class="panel-title">{{ __('screener.results') }}</h2>
                    <span class="chip tabular-nums" aria-live="polite" data-result-count>{{ trans_choice('screener.found', $stocks->total(), ['count' => Format::number((float) $stocks->total())]) }}</span>
                </div>
                <p class="text-xs text-subtle">{{ __('screener.sort_hint') }}</p>
            </div>

            <div class="group/scroll overflow-x-auto border-t border-line" x-data="{ scrolled: false }" @scroll.passive="scrolled = $el.scrollLeft > 0" :class="scrolled && 'is-scrolled'" data-results-scroll>
                <table class="min-w-full">
                    <thead>
                        <tr class="table-head">
                            @foreach ($columns as $col)
                                <th scope="col" @class([
                                    'px-3 font-medium whitespace-nowrap first:pl-5 last:pr-5',
                                    'text-right' => $numericColumns($col),
                                    'sticky left-0 z-10 bg-navy-900 group-[.is-scrolled]/scroll:shadow-[inset_-1px_0_0_var(--color-line-strong),6px_0_12px_-6px_var(--color-canvas)]' => $col === 'ticker',
                                ])
                                    aria-sort="{{ $sortBy === $col ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                                    <button type="button" wire:click="sort('{{ $col }}')" @class([
                                        'group/sort focus-ring inline-flex items-center gap-1 rounded-sm font-medium transition hover:text-primary',
                                        'text-primary' => $sortBy === $col,
                                    ])>
                                        {{ $columnTitle($col) }}
                                        @if ($sortBy === $col)
                                            <x-icon :name="$sortDirection === 'asc' ? 'chevron-up' : 'chevron-down'" class="size-3 stroke-[2.5] text-accent" />
                                        @else
                                            <x-icon name="chevron-up-down" class="size-3 text-subtle opacity-50 transition group-hover/sort:opacity-100" />
                                        @endif
                                    </button>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($stocks as $stock)
                            <tr wire:key="stock-{{ $stock->id }}" class="table-row group hover:bg-navy-800">
                                @foreach ($columns as $col)
                                    @switch($col)
                                        @case('ticker')
                                            <td class="sticky left-0 z-[1] bg-navy-900 px-3 py-1.5 whitespace-nowrap group-[.is-scrolled]/scroll:shadow-[inset_-1px_0_0_var(--color-line-strong),6px_0_12px_-6px_var(--color-canvas)] transition-colors group-hover:bg-navy-800 first:pl-5">
                                                <a href="{{ route('stocks.show', $stock) }}" wire:navigate class="focus-ring rounded-sm font-semibold text-accent hover:text-accent-hover hover:underline">{{ $stock->ticker }}</a>
                                            </td>
                                            @break
                                        @case('name')
                                            <td class="max-w-[240px] truncate px-3 py-1.5 text-muted" title="{{ $stock->name }}">{{ $stock->name }}</td>
                                            @break
                                        @case('sector')
                                        @case('industry')
                                            <td class="px-3 py-1.5 whitespace-nowrap text-muted">{{ $stock->{$col} ?? Format::NA }}</td>
                                            @break
                                        @case('price')
                                            <td class="cell-num px-3 py-1.5 font-medium text-primary last:pr-5">{{ Format::rupiah($stock->price) }}</td>
                                            @break
                                        @case('price_change_percent')
                                            <td class="cell-num px-3 py-1.5 last:pr-5"><x-change :value="$stock->price_change_percent" /></td>
                                            @break
                                        @default
                                            <td class="cell-num px-3 py-1.5 text-primary last:pr-5" data-col="{{ $col }}">{{ RatioCatalog::format($col, RatioCatalog::value($stock, $col)) }}</td>
                                    @endswitch
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-line px-5 py-3">
                {{ $stocks->links('pagination.compact') }}
            </div>
        </x-card>
    @endif
</div>
