@props(['title' => null])

<section {{ $attributes->class('rounded-xl border border-navy-700 bg-navy-800 p-4 sm:p-5') }}>
    @if ($title)
        <h2 class="mb-3 text-base font-semibold text-white">{{ $title }}</h2>
    @endif
    {{ $slot }}
</section>
