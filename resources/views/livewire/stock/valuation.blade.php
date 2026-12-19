@use('App\Support\Format')
@use('App\Support\RatioCatalog')
@php
    /** Position (0-100) of a value on a band from min to max, clamped. */
    $position = function (float $value, array $history): float {
        $span = $history['max'] - $history['min'];

        return $span <= 0 ? 50.0 : max(0.0, min(100.0, ($value - $history['min']) / $span * 100));
    };
@endphp

<div class="grid grid-cols-2 gap-5">
    @foreach ($valuation as $metric => $row)
        @php
            $display = RatioCatalog::format($metric, $row['value']);
            $history = $row['history'];
            $lower = $row['direction'] === 'lower_is_better';
            $share = $lower ? $row['percent_higher'] : $row['percentile'];
            $current = $history !== null && $history['current'] !== null ? $position($history['current'], $history) : null;
            /** Too few observations to call anything an extreme; the band waits for StockShow::MIN_BAND_OBSERVATIONS. */
            $building = $history !== null && $history['points'] < \App\Livewire\StockShow::MIN_BAND_OBSERVATIONS;
            /** A band whose min and max read the same has nothing to show yet. */
            $flat = $history !== null && RatioCatalog::format($metric, $history['min']) === RatioCatalog::format($metric, $history['max']);
        @endphp
        <x-card :title="RatioCatalog::label($metric)" class="flex flex-col" data-valuation="{{ $metric }}">
            <x-slot:actions>
                <span @class(['text-[28px] leading-[34px] font-semibold tracking-[-0.02em] tabular-nums', 'text-primary' => $row['value'] !== null, 'text-subtle' => $row['value'] === null])>{{ $display }}</span>
            </x-slot:actions>

            <p class="-mt-1 text-sm leading-5 text-muted" data-peer-sentence>
                @if ($row['value'] === null)
                    {{ __('stock.valuation.value_missing', ['metric' => RatioCatalog::label($metric)]) }}
                @elseif ($share === null || $row['peer_label'] === null)
                    {{ __('stock.valuation.no_peers') }}
                @else
                    {{ __($lower ? 'stock.valuation.lower_than' : 'stock.valuation.higher_than', [
                        'metric' => RatioCatalog::label($metric),
                        'value' => $display,
                        'percent' => Format::number($share, 0),
                        'peers' => $row['peer_label'],
                        'count' => Format::number((float) $row['peer_count']),
                    ]) }}
                @endif
            </p>

            <p @class([
                'mt-3 inline-flex h-6 items-center gap-1.5 self-start rounded-chip border px-2 text-xs font-medium tabular-nums',
                'border-chart-purple/25 bg-chart-purple/10 text-chart-purple' => $row['peer_median'] !== null,
                'border-line-strong bg-raised text-subtle' => $row['peer_median'] === null,
            ]) data-peer-median>
                <span class="size-1.5 rounded-full bg-current" aria-hidden="true"></span>
                @if ($row['peer_median'] !== null)
                    {{ __('stock.valuation.peer_median', ['value' => RatioCatalog::format($metric, $row['peer_median']), 'peers' => $row['peer_label']]) }}
                @else
                    {{ __('stock.valuation.peer_median_na') }}
                @endif
            </p>

            <div class="mt-auto pt-6" data-band="{{ $metric }}">
                @if ($history === null)
                    <p class="flex min-h-[86px] items-center justify-center rounded-control border border-dashed border-line-strong px-4 text-center text-[13px] text-subtle">{{ __('stock.valuation.no_history') }}</p>
                @elseif ($building)
                    <div class="flex min-h-[86px] items-center justify-between gap-4 rounded-control border border-dashed border-line-strong px-4 py-3" data-band-building>
                        <div class="min-w-0 flex-1">
                            <p class="text-[13px] font-medium text-muted">{{ __('stock.valuation.building', ['count' => Format::number((float) $history['points']), 'required' => \App\Livewire\StockShow::MIN_BAND_OBSERVATIONS]) }}</p>
                            <div class="mt-2 h-1 overflow-hidden rounded-full bg-navy-700" aria-hidden="true">
                                <div class="h-full rounded-full bg-control" style="width: {{ round($history['points'] / \App\Livewire\StockShow::MIN_BAND_OBSERVATIONS * 100, 2) }}%"></div>
                            </div>
                        </div>
                        <p class="shrink-0 text-right text-xs text-accent"><span class="block">{{ __('stock.valuation.today') }}</span><span class="text-[13px] font-semibold text-primary tabular-nums">{{ RatioCatalog::format($metric, $history['current']) }}</span></p>
                    </div>
                    @include('livewire.stock.partials.band-coverage')
                @elseif ($flat)
                    <div class="flex min-h-[86px] items-center justify-between gap-4 rounded-control border border-dashed border-line-strong px-4 py-3" data-band-flat>
                        <p class="text-[13px] text-subtle">{{ __('stock.valuation.no_variation') }}</p>
                        <p class="shrink-0 text-right text-xs text-accent"><span class="block">{{ __('stock.valuation.today') }}</span><span class="text-[13px] font-semibold text-primary tabular-nums">{{ RatioCatalog::format($metric, $history['current']) }}</span></p>
                    </div>
                    @include('livewire.stock.partials.band-coverage')
                @else
                    <div class="relative mx-1.5 h-1.5 rounded-full bg-navy-700" role="img" aria-label="{{ __('stock.valuation.band_label', ['metric' => RatioCatalog::label($metric)]) }}">
                        @if ($current !== null)
                            <span class="absolute inset-y-0 left-0 rounded-full bg-accent/25" style="width: {{ $current }}%"></span>
                        @endif
                        <span class="absolute top-1/2 h-4 w-0.5 -translate-x-1/2 -translate-y-1/2 rounded-full bg-muted" style="left: {{ $position($history['median'], $history) }}%" title="{{ __('stock.valuation.median') }}" data-band-median></span>
                        @if ($current !== null)
                            <span class="absolute top-1/2 size-3.5 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-navy-900 bg-accent shadow-[0_0_0_3px_var(--color-glow-green),0_0_12px_var(--color-glow-green)]" style="left: {{ $current }}%" title="{{ __('stock.valuation.today') }}" data-band-current></span>
                        @endif
                    </div>
                    <dl class="mt-4 grid grid-cols-4 gap-2 text-xs">
                        <div class="rounded-control px-2.5 py-1.5"><dt class="text-subtle">{{ __('stock.valuation.min') }}</dt><dd class="mt-0.5 text-[13px] font-medium text-primary tabular-nums">{{ RatioCatalog::format($metric, $history['min']) }}</dd></div>
                        <div class="rounded-control px-2.5 py-1.5"><dt class="flex items-center gap-1.5 text-subtle"><span class="h-2.5 w-0.5 rounded-full bg-muted" aria-hidden="true"></span>{{ __('stock.valuation.median') }}</dt><dd class="mt-0.5 text-[13px] font-medium text-primary tabular-nums">{{ RatioCatalog::format($metric, $history['median']) }}</dd></div>
                        <div class="rounded-control px-2.5 py-1.5"><dt class="text-subtle">{{ __('stock.valuation.max') }}</dt><dd class="mt-0.5 text-[13px] font-medium text-primary tabular-nums">{{ RatioCatalog::format($metric, $history['max']) }}</dd></div>
                        <div class="rounded-control border border-accent/25 bg-accent/10 px-2.5 py-1.5"><dt class="flex items-center gap-1.5 text-accent"><span class="size-1.5 rounded-full bg-accent" aria-hidden="true"></span>{{ __('stock.valuation.today') }}</dt><dd class="mt-0.5 text-[13px] font-semibold text-primary tabular-nums">{{ RatioCatalog::format($metric, $history['current']) }}</dd></div>
                    </dl>
                    @include('livewire.stock.partials.band-coverage')
                @endif
            </div>
        </x-card>
    @endforeach

    <x-card :class="count($valuation) % 2 === 0 ? 'col-span-2 flex flex-col' : 'flex flex-col'" data-valuation-note>
        <div class="flex items-start gap-3">
            <x-icon-tile icon="information" color="blue" size="lg" />
            <div class="min-w-0 space-y-2">
                <p class="panel-title">{{ __('stock.valuation.about_title') }}</p>
                <p class="text-sm leading-5 text-muted">{{ __('stock.valuation.intro') }}</p>
                <p class="text-xs leading-5 text-subtle">{{ __('stock.valuation.history_note') }}</p>
            </div>
        </div>
        <ul class="mt-auto flex flex-wrap gap-x-5 gap-y-2 pt-5 text-xs text-muted">
            <li class="flex items-center gap-1.5"><span class="size-2.5 rounded-full border-2 border-navy-900 bg-accent shadow-[0_0_0_2px_var(--color-glow-green)]" aria-hidden="true"></span>{{ __('stock.valuation.legend_today') }}</li>
            <li class="flex items-center gap-1.5"><span class="h-3 w-0.5 rounded-full bg-muted" aria-hidden="true"></span>{{ __('stock.valuation.legend_median') }}</li>
            <li class="flex items-center gap-1.5"><span class="size-1.5 rounded-full bg-chart-purple" aria-hidden="true"></span>{{ __('stock.valuation.legend_peers') }}</li>
        </ul>
    </x-card>
</div>
