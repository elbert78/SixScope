@use('App\Support\Format')
<div class="space-y-6">
    <x-card>
        <div class="space-y-4">
            <div>
                <label for="search" class="label">{{ __('screener.search') }}</label>
                <input id="search" type="search" class="input" placeholder="{{ __('screener.search_placeholder') }}" wire:model.live.debounce.300ms="search">
            </div>

            <div class="grid grid-cols-4 gap-4">
                @foreach (\App\Livewire\Screener::INDICATORS as $key)
                    @php $label = __('screener.indicators.'.$key); @endphp
                    <fieldset>
                        <legend class="label">{{ $label }}</legend>
                        <div class="flex items-center gap-2">
                            <input type="text" inputmode="decimal" class="input" placeholder="{{ __('screener.min') }}" aria-label="{{ __('screener.minimum_indicator', ['indicator' => $label]) }}" wire:model.live.debounce.500ms="filters.{{ $key }}_min">
                            <span class="text-subtle">&ndash;</span>
                            <input type="text" inputmode="decimal" class="input" placeholder="{{ __('screener.max') }}" aria-label="{{ __('screener.maximum_indicator', ['indicator' => $label]) }}" wire:model.live.debounce.500ms="filters.{{ $key }}_max">
                        </div>
                        @error("filters.{$key}_min") <p class="mt-1 text-xs text-negative">{{ $message }}</p> @enderror
                        @error("filters.{$key}_max") <p class="mt-1 text-xs text-negative">{{ $message }}</p> @enderror
                    </fieldset>
                @endforeach
            </div>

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
                        @foreach ($columns as $col => $title)
                            @php $numeric = ! in_array($col, ['ticker', 'name', 'sector']); @endphp
                            <th scope="col" class="whitespace-nowrap px-4 py-3 {{ $numeric ? 'text-right' : '' }}"
                                @if ($title) aria-sort="{{ $sortBy === $col ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}" @endif>
                                @if ($title)
                                    <button type="button" wire:click="sort('{{ $col }}')" class="font-medium hover:text-white">
                                        {{ $title }}
                                        @if ($sortBy === $col)
                                            <span class="text-accent">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                                        @endif
                                    </button>
                                @else
                                    {{ __('screener.columns.sector') }}
                                @endif
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-navy-700">
                    @foreach ($stocks as $stock)
                        <tr wire:key="stock-{{ $stock->id }}" class="hover:bg-navy-800/60">
                            <td class="whitespace-nowrap px-4 py-2.5 font-semibold"><a href="{{ route('stocks.show', $stock) }}" wire:navigate class="text-accent hover:underline">{{ $stock->ticker }}</a></td>
                            <td class="px-4 py-2.5">{{ $stock->name }}</td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-muted">{{ $stock->sector ?? Format::NA }}</td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-right">{{ Format::rupiah($stock->price) }}</td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-right"><x-change :value="$stock->price_change_percent" /></td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-right">{{ Format::marketCap($stock->market_cap) }}</td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-right">{{ Format::multiple($stock->pe_ratio) }}</td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-right">{{ Format::percent($stock->dividend_yield) }}</td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-right">{{ Format::percent($stock->revenue_growth) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-card>

        {{ $stocks->links('pagination.compact') }}
    @endif
</div>
