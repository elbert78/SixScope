@php
    use App\Support\Format;
    use App\Support\RatioCatalog;
@endphp

<div class="space-y-6">
    @if ($ignored !== [])
        <div class="alert-warning">{{ trans_choice('compare.ignored', count($ignored), ['symbols' => implode(', ', $ignored)]) }}</div>
    @endif
    @if ($overflow > 0)
        <div class="alert-warning">{{ trans_choice('compare.overflow', $overflow, ['max' => \App\Livewire\Compare::MAX_STOCKS]) }}</div>
    @endif

    <x-card :title="__('compare.selected')">
        <div class="mb-3 flex flex-wrap gap-2">
            @forelse ($stocks as $stock)
                <span wire:key="chip-{{ $stock->ticker }}" class="inline-flex items-center gap-2 rounded-full border border-navy-700 bg-navy-800 py-1 pl-3 pr-1 text-sm">
                    <span class="font-semibold">{{ $stock->ticker }}</span>
                    <button type="button" wire:click="remove('{{ $stock->ticker }}')" aria-label="{{ __('compare.remove_named', ['ticker' => $stock->ticker]) }}" class="flex size-6 items-center justify-center rounded-full text-muted hover:bg-navy-600 hover:text-white">&times;</button>
                </span>
            @empty
                <span class="text-sm text-muted">{{ __('compare.none_selected') }}</span>
            @endforelse
        </div>

        @if ($isFull)
            <p class="text-sm text-muted">{{ __('compare.full', ['max' => \App\Livewire\Compare::MAX_STOCKS]) }}</p>
        @else
            <div class="relative max-w-md">
                <input type="search" wire:model.live.debounce.200ms="search" placeholder="{{ __('compare.add_placeholder') }}" autocomplete="off" aria-label="{{ __('compare.add_label') }}" class="input">
                @if (trim($search) !== '')
                    <div class="absolute left-0 right-0 z-20 mt-1 overflow-hidden rounded-xl border border-navy-700 bg-navy-900 shadow-xl shadow-black/40">
                        @forelse ($results as $result)
                            <button type="button" wire:key="result-{{ $result->ticker }}" wire:click="add('{{ $result->ticker }}')" class="flex w-full items-baseline gap-2 px-3 py-2 text-left text-sm hover:bg-navy-800">
                                <span class="font-semibold">{{ $result->ticker }}</span>
                                <span class="truncate text-muted">{{ $result->name }}</span>
                            </button>
                        @empty
                            <p class="px-3 py-2 text-sm text-muted">{{ __('common.no_matching_stocks') }}</p>
                        @endforelse
                    </div>
                @endif
            </div>
        @endif

        @if ($stocks->count() < 2)
            <p class="mt-3 text-sm text-accent">{{ __('compare.select_two') }}</p>
        @endif
    </x-card>

    @if ($stocks->count() >= 2)
        <x-card :title="__('compare.comparison')">
            <div class="-mx-5 overflow-x-auto">
                <table class="w-full min-w-max border-separate border-spacing-0 text-sm">
                    <thead>
                        <tr>
                            <th class="sticky left-0 z-10 border-b border-navy-700 bg-navy-900 px-5 py-2 text-left text-xs font-medium text-muted">{{ __('compare.indicator') }}</th>
                            @foreach ($stocks as $stock)
                                <th wire:key="th-{{ $stock->ticker }}" class="border-b border-navy-700 px-5 py-2 text-right">
                                    <a href="{{ route('stocks.show', $stock) }}" wire:navigate class="font-semibold text-white hover:text-accent">{{ $stock->ticker }}</a>
                                    <div class="max-w-40 truncate text-xs font-normal text-muted">{{ $stock->name }}</div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <th scope="row" class="sticky left-0 z-10 border-b border-navy-700 bg-navy-900 px-5 py-2.5 text-left text-xs font-medium text-muted">{{ __('compare.rows.price') }}</th>
                            @foreach ($stocks as $stock)
                                <td class="whitespace-nowrap border-b border-navy-700 px-5 py-2.5 text-right">{{ Format::rupiah($stock->price) }}</td>
                            @endforeach
                        </tr>
                        <tr data-row="price_change_percent">
                            <th scope="row" class="sticky left-0 z-10 border-b border-navy-700 bg-navy-900 px-5 py-2.5 text-left text-xs font-medium text-muted">{{ __('compare.rows.change') }}</th>
                            @foreach ($stocks as $stock)
                                <td @class([
                                    'whitespace-nowrap border-b border-navy-700 px-5 py-2.5 text-right',
                                    'bg-accent/10 font-semibold' => in_array($stock->ticker, $best['price_change_percent'] ?? [], true),
                                ])><x-change :value="$stock->price_change_percent" /></td>
                            @endforeach
                        </tr>
                        <tr>
                            <th scope="row" class="sticky left-0 z-10 border-b border-navy-700 bg-navy-900 px-5 py-2.5 text-left text-xs font-medium text-muted">{{ __('compare.rows.sector') }}</th>
                            @foreach ($stocks as $stock)
                                <td class="whitespace-nowrap border-b border-navy-700 px-5 py-2.5 text-right">{{ $stock->sector ?: Format::NA }}</td>
                            @endforeach
                        </tr>
                        @foreach (RatioCatalog::GROUPS as $group)
                            <tr>
                                <th colspan="{{ $stocks->count() + 1 }}" scope="colgroup" class="sticky left-0 border-b border-navy-700 bg-navy-950 px-5 py-2 text-left text-xs font-semibold uppercase tracking-wide text-accent">{{ __('ratios.groups.'.$group) }}</th>
                            </tr>
                            @foreach (RatioCatalog::inGroup($group) as $key)
                                <tr data-row="{{ $key }}">
                                    <th scope="row" class="sticky left-0 z-10 border-b border-navy-700 bg-navy-900 px-5 py-2.5 text-left text-xs font-medium text-muted">{{ RatioCatalog::label($key) }}</th>
                                    @foreach ($stocks as $stock)
                                        <td wire:key="td-{{ $key }}-{{ $stock->ticker }}" @class([
                                            'whitespace-nowrap border-b border-navy-700 px-5 py-2.5 text-right',
                                            'bg-accent/10 font-semibold' => in_array($stock->ticker, $best[$key] ?? [], true),
                                        ])>
                                            @if (! RatioCatalog::appliesTo($stock, $key))
                                                <span class="text-subtle" title="{{ __('ratios.na_for_banks_hint') }}">{{ __('ratios.na_for_banks') }}</span>
                                            @else
                                                {{ RatioCatalog::format($key, RatioCatalog::value($stock, $key)) }}
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-3 text-xs text-subtle">{{ __('compare.best_note') }}</p>
        </x-card>

        <x-card :title="__('compare.performance')">
            @if ($chart['payload']['datasets'] === [])
                <x-empty-state>{{ __('compare.no_history') }}</x-empty-state>
            @else
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <p class="text-xs text-muted">{{ __('compare.return_note') }}</p>
                    <x-range-toggle :ranges="$chart['availability']" :active="$chart['active']" />
                </div>

                <div wire:ignore x-data="priceChart(@js($chart['payload']))" @chart-data.window="update($event.detail.chart)" class="relative h-96">
                    <canvas x-ref="canvas" role="img" aria-label="{{ __('compare.chart_label') }}"></canvas>
                </div>
            @endif
            @if ($chart['withoutHistory'] !== [])
                <p class="mt-3 text-xs text-muted">{{ __('compare.without_history', ['tickers' => implode(', ', $chart['withoutHistory'])]) }}</p>
            @endif
        </x-card>
    @endif
</div>
