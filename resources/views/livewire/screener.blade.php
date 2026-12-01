<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">Stock Screener</h1>
        <button type="button" class="btn-secondary md:hidden" x-data @click="$dispatch('toggle-filters')">Filters</button>
    </div>

    <x-panel x-data="{ open: window.innerWidth >= 768 }" @toggle-filters.window="open = !open">
        <div x-show="open" x-cloak class="space-y-4">
            <div>
                <label for="search" class="label">Search</label>
                <input id="search" type="search" class="input" placeholder="Ticker or company name" wire:model.live.debounce.300ms="search">
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach (\App\Livewire\Screener::INDICATORS as $key => $label)
                    <fieldset>
                        <legend class="label">{{ $label }}</legend>
                        <div class="flex items-center gap-2">
                            <input type="text" inputmode="decimal" class="input" placeholder="Min" aria-label="Minimum {{ $label }}" wire:model.live.debounce.500ms="filters.{{ $key }}_min">
                            <span class="text-gray-500">&ndash;</span>
                            <input type="text" inputmode="decimal" class="input" placeholder="Max" aria-label="Maximum {{ $label }}" wire:model.live.debounce.500ms="filters.{{ $key }}_max">
                        </div>
                        @error("filters.{$key}_min") <p class="mt-1 text-xs text-negative">{{ $message }}</p> @enderror
                        @error("filters.{$key}_max") <p class="mt-1 text-xs text-negative">{{ $message }}</p> @enderror
                    </fieldset>
                @endforeach
            </div>

            <div class="flex flex-wrap items-end gap-3">
                <div class="md:hidden">
                    <label for="sort" class="label">Sort by</label>
                    <select id="sort" class="input" wire:model.live="sortBy">
                        <option value="">Ticker (default)</option>
                        @foreach ($columns as $col => $title)
                            @if ($title && $col !== 'ticker')
                                <option value="{{ $col }}">{{ $title }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div class="md:hidden">
                    <label for="direction" class="label">Order</label>
                    <select id="direction" class="input" wire:model.live="sortDirection">
                        <option value="asc">Ascending</option>
                        <option value="desc">Descending</option>
                    </select>
                </div>
                <button type="button" class="btn-secondary" wire:click="resetFilters">Reset filters</button>
            </div>

            @auth
                <div class="grid gap-4 border-t border-navy-700 pt-4 md:grid-cols-2" data-saved-screens>
                    <div>
                        <label for="saveName" class="label">Save this screen</label>
                        <form wire:submit="saveScreen" class="flex gap-2">
                            <input id="saveName" type="text" class="input" maxlength="60" placeholder="Screen name" wire:model="saveName">
                            <button type="submit" class="btn">{{ $confirmingOverwrite ? 'Overwrite' : 'Save screen' }}</button>
                        </form>
                        @error('saveName') <p class="mt-1 text-xs text-negative">{{ $message }}</p> @enderror
                        @if ($confirmingOverwrite)
                            <p class="mt-1 text-xs text-yellow-400">
                                A screen named "{{ $saveName }}" already exists. Click Overwrite to replace it.
                                <button type="button" class="underline" wire:click="cancelOverwrite">Cancel</button>
                            </p>
                        @endif
                    </div>
                    <div>
                        <span class="label">My screens</span>
                        @forelse ($savedScreens as $screen)
                            <div class="flex items-center justify-between gap-2 py-1 text-sm" wire:key="screen-{{ $screen->id }}">
                                <button type="button" class="truncate text-left text-accent hover:underline" wire:click="loadScreen({{ $screen->id }})">{{ $screen->name }}</button>
                                <button type="button" class="text-xs text-gray-400 hover:text-negative" wire:click="deleteScreen({{ $screen->id }})" wire:confirm="Delete this saved screen?" aria-label="Delete {{ $screen->name }}">Delete</button>
                            </div>
                        @empty
                            <p class="text-sm text-gray-400">No saved screens yet.</p>
                        @endforelse
                    </div>
                </div>
            @endauth
        </div>
    </x-panel>

    <p class="text-sm text-gray-400" aria-live="polite">{{ $stocks->count() }} {{ \Illuminate\Support\Str::plural('stock', $stocks->count()) }} found</p>

    @if ($stocks->isEmpty())
        <x-empty-state>
            <p>No stocks match your filters</p>
            <button type="button" class="btn-secondary mt-4" wire:click="resetFilters">Reset filters</button>
        </x-empty-state>
    @else
        <div class="overflow-x-auto rounded-xl border border-navy-700 bg-navy-800">
            <table class="min-w-full text-sm">
                <thead class="border-b border-navy-700 text-left text-xs uppercase text-gray-400">
                    <tr>
                        @foreach ($columns as $col => $title)
                            @php $numeric = ! in_array($col, ['ticker', 'name', 'sector']); @endphp
                            <th scope="col" class="whitespace-nowrap px-3 py-3 {{ $numeric ? 'text-right' : '' }}"
                                @if ($title) aria-sort="{{ $sortBy === $col ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}" @endif>
                                @if ($title)
                                    <button type="button" wire:click="sort('{{ $col }}')" class="font-semibold uppercase hover:text-white">
                                        {{ $title }}
                                        @if ($sortBy === $col)
                                            <span class="text-accent">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                                        @endif
                                    </button>
                                @else
                                    Sector
                                @endif
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-navy-700">
                    @foreach ($stocks as $stock)
                        <tr wire:key="stock-{{ $stock->id }}" class="hover:bg-navy-700/50">
                            <td class="whitespace-nowrap px-3 py-2 font-semibold"><a href="{{ route('stocks.show', $stock) }}" wire:navigate class="text-accent hover:underline">{{ $stock->ticker }}</a></td>
                            <td class="px-3 py-2">{{ $stock->name }}</td>
                            <td class="whitespace-nowrap px-3 py-2 text-gray-400">{{ $stock->sector ?? 'N/A' }}</td>
                            <td class="whitespace-nowrap px-3 py-2 text-right">{{ \App\Support\Format::rupiah($stock->price) }}</td>
                            <td class="whitespace-nowrap px-3 py-2 text-right"><x-change :value="$stock->price_change_percent" /></td>
                            <td class="whitespace-nowrap px-3 py-2 text-right">{{ \App\Support\Format::marketCap($stock->market_cap) }}</td>
                            <td class="whitespace-nowrap px-3 py-2 text-right">{{ \App\Support\Format::ratio($stock->pe_ratio) }}</td>
                            <td class="whitespace-nowrap px-3 py-2 text-right">{{ \App\Support\Format::percent($stock->dividend_yield) }}</td>
                            <td class="whitespace-nowrap px-3 py-2 text-right">{{ \App\Support\Format::percent($stock->revenue_growth) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
