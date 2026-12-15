{{-- Card (DES-4): navy-900, 1px navy-700 border, 16px radius. `flush` removes padding for tables. --}}
@props(['title' => null, 'flush' => false])

<section {{ $attributes->class(['rounded-card border border-navy-700 bg-navy-900', 'p-5' => ! $flush]) }}>
    @if ($title)
        <h2 @class(['text-base font-semibold text-white', 'mb-4' => ! $flush, 'p-5 pb-3' => $flush])>{{ $title }}</h2>
    @endif
    {{ $slot }}
</section>
