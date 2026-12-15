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
@endphp
<div class="space-y-6">
    <x-card>
        <div class="space-y-4">
            <div>
                <label for="search" class="label">{{ __('screener.search') }}</label>
                <input id="search" type="search" class="input" placeholder="{{ __('screener.search_placeholder') }}" wire:model.live.debounce.300ms="search">
            </div>

            <div class="grid grid-cols-4 gap-4">
                <div>
                    <label for="filter-sector" class="label">{{ __('screener.sector') }}</label>
                    <select id="filter-sector" class="input" wire:model.live="filters.sector">
                        <option value="">{{ __('screener.all_sectors') }}</option>
                        @foreach ($sectors as $sector)
                            <option value="{{ $sector }}">{{ $sector }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter-industry" class="label">{{ __('screener.industry') }}</label>
                    <select id="filter-industry" class="input" wire:model.live="filters.industry">
                        <option value="">{{ __('screener.all_industries') }}</option>
                        @foreach ($industries as $industry)
                            <option value="{{ $industry }}">{{ $industry }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end pb-2">
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" class="size-4 accent-accent" wire:model.live="filters.lq45" @checked(($filters['lq45'] ?? '') === '1')>
                        {{ __('screener.lq45_only') }}
                    </label>
                </div>
            </div>

            @php
                $moreKeys = array_values(array_diff(Screener::indicators(), Screener::PRIMARY_INDICATORS));
                $moreActive = collect($moreKeys)->contains(fn ($key) => ($filters[$key.'_min'] ?? '') !== '' || ($filters[$key.'_max'] ?? '') !== '');
            @endphp

            <div class="grid grid-cols-4 gap-4">
                @foreach (Screener::PRIMARY_INDICATORS as $key)
                    @include('livewire.partials.screener-filter', ['key' => $key])
                @endforeach
            </div>

            <details class="rounded-xl border border-navy-700 p-4" data-more-filters x-data="{ open: @js($moreActive) }" :open="open" @toggle="open = $event.target.open">
                <summary class="cursor-pointer text-sm font-medium text-accent">{{ __('screener.more_filters') }}</summary>
                <div class="mt-4 grid grid-cols-4 gap-4">
                    @foreach ($moreKeys as $key)
                        @include('livewire.partials.screener-filter', ['key' => $key])
                    @endforeach
                </div>
            </details>

            <details class="rounded-xl border border-navy-700 p-4" data-column-picker x-data="{ open: false }" :open="open" @toggle="open = $event.target.open">
                <summary class="cursor-pointer text-sm font-medium text-accent">{{ __('screener.choose_columns') }}</summary>
                <div class="mt-4 grid grid-cols-4 gap-x-4 gap-y-2">
                    @foreach (array_values(array_diff(Screener::availableColumns(), ['ticker'])) as $col)
                        <label class="flex items-center gap-2 text-sm" wire:key="col-{{ $col }}">
                            <input type="checkbox" class="size-4 accent-accent" wire:model.live="columns" value="{{ $col }}">
                            {{ $columnTitle($col) }}
                        </label>
                    @endforeach
                </div>
            </details>

            <div class="flex flex-wrap items-end gap-3">
                <button type="button" class="btn-secondary" wire:click="resetFilters">{{ __('screener.reset_filters') }}</button>
            </div>

            @auth
                <div class="grid grid-cols-2 gap-4 border-t border-navy-700 pt-4" data-saved-screens>
                    <div>
                        <label for="saveName" class="label">{{ __('screener.save_this_screen') }}</label>
                        <form wire:submit="saveScreen" class="flex gap-2">
                            <input id="saveName" type="text" class="input" maxlength="60" placeholder="{{ __('screener.screen_name') }}" wire:model="saveName">
                            <button type="submit" class="btn shrink-0">{{ $confirmingOverwrite ? __('screener.overwrite') : __('screener.save_screen') }}</button>
                        </form>
                        @error('saveName') <p class="mt-1 text-xs text-negative">{{ $message }}</p> @enderror
                        @if ($confirmingOverwrite)
                            <p class="mt-1 text-xs text-warning">
                                {{ __('screener.overwrite_warning', ['name' => $saveName]) }}
                                <button type="button" class="underline" wire:click="cancelOverwrite">{{ __('common.cancel') }}</button>
                            </p>
                        @endif
                    </div>
                    <div>
                        <span class="label">{{ __('screener.my_screens') }}</span>
                        @forelse ($savedScreens as $screen)
                            <div class="flex items-center justify-between gap-2 py-1 text-sm" wire:key="screen-{{ $screen->id }}">
                                <button type="button" class="truncate text-left text-accent hover:underline" wire:click="loadScreen({{ $screen->id }})">{{ $screen->name }}</button>
                                <button type="button" class="text-xs text-muted hover:text-negative" wire:click="deleteScreen({{ $screen->id }})" wire:confirm="{{ __('screener.delete_confirm') }}" aria-label="{{ __('screener.delete_named', ['name' => $screen->name]) }}">{{ __('screener.delete') }}</button>
                            </div>
                        @empty
                            <p class="text-sm text-muted">{{ __('screener.no_saved_screens') }}</p>
                        @endforelse
                    </div>
                </div>
            @endauth
        </div>
    </x-card>

    <p class="text-sm text-muted" aria-live="polite">{{ trans_choice('screener.found', $stocks->total(), ['count' => Format::number((float) $stocks->total())]) }}</p>

    @if ($stocks->isEmpty())
        <x-empty-state>
            <p>{{ __('screener.no_matches') }}</p>
            <button type="button" class="btn-secondary mt-4" wire:click="resetFilters">{{ __('screener.reset_filters') }}</button>
        </x-empty-state>
    @else
        <x-card flush class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="table-head">
                    <tr>
                        @foreach ($columns as $col)
                            <th scope="col" class="whitespace-nowrap px-4 py-3 {{ $numericColumns($col) ? 'text-right' : '' }}"
                                aria-sort="{{ $sortBy === $col ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                                <button type="button" wire:click="sort('{{ $col }}')" class="font-medium hover:text-white">
                                    {{ $columnTitle($col) }}
                                    @if ($sortBy === $col)
                                        <span class="text-accent">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                                    @endif
                                </button>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-navy-700">
                    @foreach ($stocks as $stock)
                        <tr wire:key="stock-{{ $stock->id }}" class="hover:bg-navy-800/60">
                            @foreach ($columns as $col)
                                @switch($col)
                                    @case('ticker')
                                        <td class="whitespace-nowrap px-4 py-2.5 font-semibold"><a href="{{ route('stocks.show', $stock) }}" wire:navigate class="text-accent hover:underline">{{ $stock->ticker }}</a></td>
                                        @break
                                    @case('name')
                                        <td class="px-4 py-2.5">{{ $stock->name }}</td>
                                        @break
                                    @case('sector')
                                    @case('industry')
                                        <td class="whitespace-nowrap px-4 py-2.5 text-muted">{{ $stock->{$col} ?? Format::NA }}</td>
                                        @break
                                    @case('price')
                                        <td class="whitespace-nowrap px-4 py-2.5 text-right">{{ Format::rupiah($stock->price) }}</td>
                                        @break
                                    @case('price_change_percent')
                                        <td class="whitespace-nowrap px-4 py-2.5 text-right"><x-change :value="$stock->price_change_percent" /></td>
                                        @break
                                    @default
                                        <td class="whitespace-nowrap px-4 py-2.5 text-right" data-col="{{ $col }}">{{ RatioCatalog::format($col, RatioCatalog::value($stock, $col)) }}</td>
                                @endswitch
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-card>

        {{ $stocks->links('pagination.compact') }}
    @endif
</div>
