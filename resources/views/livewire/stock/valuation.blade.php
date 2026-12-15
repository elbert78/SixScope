@use('App\Support\Format')
@use('App\Support\RatioCatalog')
@php
    /** Position (0-100) of a value on a band from min to max, clamped. */
    $position = function (float $value, array $history): float {
        $span = $history['max'] - $history['min'];

        return $span <= 0 ? 50.0 : max(0.0, min(100.0, ($value - $history['min']) / $span * 100));
    };
@endphp

<p class="text-sm text-muted">{{ __('stock.valuation.intro') }}</p>

<div class="grid grid-cols-2 gap-6">
    @foreach ($valuation as $metric => $row)
        @php
            $display = RatioCatalog::format($metric, $row['value']);
            $history = $row['history'];
            $lower = $row['direction'] === 'lower_is_better';
            $share = $lower ? $row['percent_higher'] : $row['percentile'];
        @endphp
        <x-card :title="RatioCatalog::label($metric)" data-valuation="{{ $metric }}">
            <p class="text-2xl font-bold">{{ $display }}</p>

            <p class="mt-2 text-sm text-muted" data-peer-sentence>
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

            <p class="mt-1 text-xs text-subtle" data-peer-median>
                @if ($row['peer_median'] !== null)
                    {{ __('stock.valuation.peer_median', ['value' => RatioCatalog::format($metric, $row['peer_median']), 'peers' => $row['peer_label']]) }}
                @else
                    {{ __('stock.valuation.peer_median_na') }}
                @endif
            </p>

            <div class="mt-5" data-band="{{ $metric }}">
                @if ($history === null)
                    <p class="text-sm text-muted">{{ __('stock.valuation.no_history') }}</p>
                @else
                    <div class="relative h-2 rounded-full bg-navy-700" role="img" aria-label="{{ __('stock.valuation.band_label', ['metric' => RatioCatalog::label($metric)]) }}">
                        <span class="absolute top-1/2 h-4 w-0.5 -translate-x-1/2 -translate-y-1/2 bg-muted" style="left: {{ $position($history['median'], $history) }}%" title="{{ __('stock.valuation.median') }}" data-band-median></span>
                        @if ($history['current'] !== null)
                            <span class="absolute top-1/2 size-3.5 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-navy-950 bg-accent" style="left: {{ $position($history['current'], $history) }}%" title="{{ __('stock.valuation.today') }}" data-band-current></span>
                        @endif
                    </div>
                    <dl class="mt-3 grid grid-cols-4 gap-2 text-xs">
                        <div><dt class="text-subtle">{{ __('stock.valuation.min') }}</dt><dd class="font-medium">{{ RatioCatalog::format($metric, $history['min']) }}</dd></div>
                        <div><dt class="text-subtle">{{ __('stock.valuation.median') }}</dt><dd class="font-medium">{{ RatioCatalog::format($metric, $history['median']) }}</dd></div>
                        <div><dt class="text-subtle">{{ __('stock.valuation.max') }}</dt><dd class="font-medium">{{ RatioCatalog::format($metric, $history['max']) }}</dd></div>
                        <div><dt class="text-accent">{{ __('stock.valuation.today') }}</dt><dd class="font-medium">{{ RatioCatalog::format($metric, $history['current']) }}</dd></div>
                    </dl>
                    <p class="mt-2 text-xs text-subtle" data-history-years>{{ __('stock.valuation.covers_years', ['years' => Format::number($history['years'], 1)]) }}</p>
                @endif
            </div>
        </x-card>
    @endforeach
</div>

<p class="text-xs text-subtle">{{ __('stock.valuation.history_note') }}</p>
