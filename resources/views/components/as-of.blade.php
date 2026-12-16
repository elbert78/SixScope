{{-- The As Of line of a price or card (DATA-11). Renders nothing when there is no time. Usage: <x-as-of :at="$stock->as_of" /> --}}
@props(['at' => null])

@if ($at)
    <span {{ $attributes->class('text-xs text-subtle tabular-nums') }} data-as-of>{{ __('nav.as_of', ['time' => \App\Support\Format::asOf($at)]) }}</span>
@endif
