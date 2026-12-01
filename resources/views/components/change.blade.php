{{-- Coloured signed change. Usage: <x-change :value="$stock->price_change_percent" /> (percent) or type="rupiah". --}}
@props(['value' => null, 'type' => 'percent'])

<span {{ $attributes->class(\App\Support\Format::changeClass($value)) }}>{{ $type === 'rupiah' ? \App\Support\Format::signedRupiah($value) : \App\Support\Format::percent($value, true) }}</span>
