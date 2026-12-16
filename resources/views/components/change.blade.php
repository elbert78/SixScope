{{-- Coloured signed change (positive green, negative red, zero muted). Usage: <x-change :value="$stock->price_change_percent" /> (percent), type="rupiah" or type="ratio" (index points). --}}
@props(['value' => null, 'type' => 'percent'])

<span {{ $attributes->class([\App\Support\Format::changeClass($value), 'whitespace-nowrap tabular-nums']) }}>{{ match ($type) {
    'rupiah' => \App\Support\Format::signedRupiah($value),
    'ratio' => (($value ?? 0) > 0 ? '+' : '').\App\Support\Format::ratio($value),
    default => \App\Support\Format::percent($value, true),
} }}</span>