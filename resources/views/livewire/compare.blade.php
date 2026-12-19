@php
    use App\Livewire\Compare;
    use App\Support\Format;
    use App\Support\RatioCatalog;

    // Series colours in selection order (accent, orange, purple, blue, pink), matching the chart (ChartPalette::SERIES).
    $tones = ['green', 'orange', 'purple', 'blue', 'pink'];
    $slotClasses = [
        'green' => 'border-accent/35 bg-accent/[0.06]',
        'orange' => 'border-chart-orange/35 bg-chart-orange/[0.06]',
        'purple' => 'border-chart-purple/35 bg-chart-purple/[0.06]',
        'blue' => 'border-chart-blue/35 bg-chart-blue/[0.06]',
        'pink' => 'border-chart-pink/35 bg-chart-pink/[0.06]',
    ];
    $dotClasses = [
        'green' => 'bg-accent',
        'orange' => 'bg-chart-orange',
        'purple' => 'bg-chart-purple',
        'blue' => 'bg-chart-blue',
        'pink' => 'bg-chart-pink',
    ];
    $toneFor = fn (int $index): string => $tones[$index % count($tones)];
    $count = $stocks->count();
    $cell = 'border-b border-line/70 px-4 py-2.5 text-right whitespace-nowrap tabular-nums';
    $rowHead = 'sticky left-0 z-10 border-b border-line/70 bg-navy-900 py-2.5 pr-4 pl-5 text-left text-[13px] font-medium text-muted shadow-[inset_-1px_0_0_var(--color-line)] transition-colors group-hover:bg-navy-800';
    $rowClass = 'group transition-colors hover:bg-navy-800';
@endphp

<div>
    <x-page-heading :title="__('compare.heading')" :subtitle="__('compare.subtitle', ['max' => Compare::MAX_STOCKS])" />

    <div class="space-y-5">
        @if ($ignored !== [])
            <div class="alert-warning" role="status"><x-icon name="warning" class="size-5 shrink-0" />{{ trans_choice('compare.ignored', count($ignored), ['symbols' => implode(', ', $ignored)]) }}</div>
        @endif
        @if ($overflow > 0)
            <div class="alert-warning" role="status"><x-icon name="warning" class="size-5 shrink-0" />{{ trans_choice('compare.overflow', $overflow, ['max' => Compare::MAX_STOCKS]) }}</div>
        @endif

        <x-card :title="__('compare.selected')" :subtitle="__('compare.selection_hint')" data-compare-selection>
            <x-slot:actions>
                <span @class(['chip tabular-nums', 'text-primary' => $count >= 2]) data-compare-count aria-label="{{ __('compare.count_label', ['count' => $count, 'max' => Compare::MAX_STOCKS]) }}">{{ $count }}/{{ Compare::MAX_STOCKS }}</span>
            </x-slot:actions>

            <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
                @if ($isFull)
                    <p class="flex items-center gap-2 text-sm text-muted"><x-icon name="information" class="size-4 shrink-0 text-subtle" />{{ __('compare.full', ['max' => Compare::MAX_STOCKS]) }}</p>
                @else
                    <div class="relative w-full max-w-md">
                        <label for="compare-search" class="label">{{ __('compare.add_label') }}</label>
                        <div class="relative">
                            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-subtle" />
                            <input id="compare-search" type="search" wire:model.live.debounce.200ms="search" placeholder="{{ __('compare.add_placeholder') }}" autocomplete="off" class="input pl-9">
                        </div>
                        @if (trim($search) !== '')
                            <div class="dropdown absolute right-0 left-0 z-30 mt-1">
                                @forelse ($results as $result)
                                    <button type="button" wire:key="result-{{ $result->ticker }}" wire:click="add('{{ $result->ticker }}')" class="dropdown-item">
                                        <x-icon-tile :ticker="$result->ticker" />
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

                @if ($count < 2)
                    <p class="flex items-center gap-2 pb-2.5 text-sm text-muted" data-compare-minimum>
                        <x-icon name="information" class="size-4 shrink-0 text-accent" />
                        {{ __('compare.select_two') }}
                    </p>
                @endif
            </div>

            <ul class="mt-5 grid grid-cols-5 gap-3" aria-label="{{ __('compare.selected') }}">
                @foreach ($stocks as $stock)
                    @php $tone = $toneFor($loop->index); @endphp
                    <li wire:key="chip-{{ $stock->ticker }}" @class(['relative flex h-16 min-w-0 items-center gap-3 rounded-xl border py-2 pr-9 pl-3', $slotClasses[$tone]]) data-compare-chip="{{ $stock->ticker }}">
                        <x-icon-tile :ticker="$stock->ticker" :color="$tone" />
                        <span class="min-w-0">
                            <a href="{{ route('stocks.show', $stock) }}" wire:navigate class="block text-sm font-semibold text-primary hover:underline">{{ $stock->ticker }}</a>
                            <span class="block truncate text-xs text-muted" title="{{ $stock->name }}">{{ $stock->name }}</span>
                        </span>
                        <button type="button" wire:click="remove('{{ $stock->ticker }}')" aria-label="{{ __('compare.remove_named', ['ticker' => $stock->ticker]) }}" class="absolute top-1/2 right-2 flex size-7 -translate-y-1/2 items-center justify-center rounded-lg text-subtle transition hover:bg-hover hover:text-primary focus:outline-none focus-visible:shadow-focus">
                            <x-icon name="x-mark" class="size-4" />
                        </button>
                    </li>
                @endforeach
                @for ($slot = $count; $slot < Compare::MAX_STOCKS; $slot++)
                    <li class="flex h-16 items-center gap-3 rounded-xl border border-dashed border-line-strong px-3 text-[13px] text-subtle" wire:key="slot-{{ $slot }}" data-compare-slot>
                        <span class="inline-flex size-7 shrink-0 items-center justify-center rounded-lg border border-dashed border-line-strong text-xs tabular-nums" aria-hidden="true">{{ $slot + 1 }}</span>
                        {{ __('compare.open_slot') }}
                    </li>
                @endfor
            </ul>
        </x-card>

        @if ($count < 2)
            <x-empty-state icon="scale" :title="__('compare.empty_title')">
                {{ __('compare.empty_body') }}
            </x-empty-state>
        @else
            <x-card :title="__('compare.performance')" :subtitle="__('compare.return_note')" data-card="compare-chart">
                @if ($chart['payload']['datasets'] !== [])
                    <x-slot:actions>
                        <x-range-toggle :ranges="$chart['availability']" :active="$chart['active']" />
                    </x-slot:actions>
                @endif

                @if ($chart['payload']['datasets'] === [])
                    <x-empty-state compact embedded>{{ __('compare.no_history') }}</x-empty-state>
                @else
                    <div wire:ignore x-data="priceChart(@js($chart['payload']))" @chart-data.window="update($event.detail.chart)" class="plot [--plot-height:280px]">
                        <canvas x-ref="canvas" role="img" aria-label="{{ __('compare.chart_label') }}"></canvas>
                    </div>
                @endif
                @if ($chart['withoutHistory'] !== [])
                    <p class="mt-3 flex items-center gap-2 text-xs text-muted"><x-icon name="information" class="size-4 shrink-0 text-subtle" />{{ __('compare.without_history', ['tickers' => implode(', ', $chart['withoutHistory'])]) }}</p>
                @endif
            </x-card>

            <x-card flush :title="__('compare.comparison')" :subtitle="__('compare.matrix_hint')" data-card="compare-matrix">
                <p class="flex items-start gap-2.5 border-t border-line px-5 py-3 text-xs leading-5 text-muted" data-best-note>
                    <span class="mt-0.5 inline-flex size-4 shrink-0 items-center justify-center rounded border border-accent/40 bg-accent/15 text-accent" aria-hidden="true"><x-icon name="check" class="size-3 stroke-[2.5]" /></span>
                    {{ __('compare.best_note') }}
                </p>
                <div class="overflow-x-auto border-t border-line">
                    <table class="w-full min-w-max border-separate border-spacing-0 text-[13px]">
                        <thead>
                            <tr>
                                <th scope="col" class="sticky left-0 z-20 h-14 w-56 border-b border-line bg-navy-900 pr-4 pl-5 text-left text-xs font-medium text-subtle">{{ __('compare.indicator') }}</th>
                                @foreach ($stocks as $stock)
                                    <th scope="col" wire:key="th-{{ $stock->ticker }}" class="min-w-[168px] border-b border-line px-4 py-2.5 text-right font-normal last:pr-5">
                                        <span class="flex items-center justify-end gap-2.5">
                                            <span class="min-w-0 text-right">
                                                <a href="{{ route('stocks.show', $stock) }}" wire:navigate class="block text-sm font-semibold text-primary hover:text-accent">{{ $stock->ticker }}</a>
                                                <span class="block max-w-40 truncate text-xs text-muted" title="{{ $stock->name }}">{{ $stock->name }}</span>
                                            </span>
                                            <span @class(['size-2 shrink-0 rounded-full', $dotClasses[$toneFor($loop->index)]]) aria-hidden="true"></span>
                                        </span>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="{{ $rowClass }}">
                                <th scope="row" class="{{ $rowHead }}">{{ __('compare.rows.price') }}</th>
                                @foreach ($stocks as $stock)
                                    <td class="{{ $cell }} font-medium text-primary last:pr-5">{{ Format::rupiah($stock->price) }}</td>
                                @endforeach
                            </tr>
                            <tr data-row="price_change_percent" class="{{ $rowClass }}">
                                <th scope="row" class="{{ $rowHead }}">{{ __('compare.rows.change') }}</th>
                                @foreach ($stocks as $stock)
                                    @php $isBest = in_array($stock->ticker, $best['price_change_percent'] ?? [], true); @endphp
                                    <td @class([
                                        $cell.' last:pr-5',
                                        'bg-accent/10 font-semibold' => $isBest,
                                    ])>@if ($isBest)@include('livewire.partials.compare-best-mark')@endif<x-change :value="$stock->price_change_percent" /></td>
                                @endforeach
                            </tr>
                            <tr class="{{ $rowClass }}">
                                <th scope="row" class="{{ $rowHead }}">{{ __('compare.rows.sector') }}</th>
                                @foreach ($stocks as $stock)
                                    <td class="{{ $cell }} text-muted last:pr-5">{{ $stock->sector ?: Format::NA }}</td>
                                @endforeach
                            </tr>
                            @foreach (RatioCatalog::GROUPS as $group)
                                <tr>
                                    <th colspan="{{ $count + 1 }}" scope="colgroup" class="border-b border-line bg-navy-950/60 p-0 text-left">
                                        <span class="sticky left-0 inline-block py-2 pr-4 pl-5 text-[11px] font-semibold tracking-wider text-accent uppercase">{{ __('ratios.groups.'.$group) }}</span>
                                    </th>
                                </tr>
                                @foreach (RatioCatalog::inGroup($group) as $key)
                                    <tr data-row="{{ $key }}" class="{{ $rowClass }}">
                                        <th scope="row" class="{{ $rowHead }}">{{ RatioCatalog::label($key) }}</th>
                                        @foreach ($stocks as $stock)
                                            @php $isBest = in_array($stock->ticker, $best[$key] ?? [], true); @endphp
                                            <td wire:key="td-{{ $key }}-{{ $stock->ticker }}" @class([
                                                $cell.' text-primary last:pr-5',
                                                'bg-accent/10 font-semibold' => $isBest,
                                            ])>
                                                @if ($isBest)
                                                    @include('livewire.partials.compare-best-mark')
                                                @endif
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
            </x-card>
        @endif
    </div>
</div>
