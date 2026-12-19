{{--
    Card (DES-4): navy-900, 1px navy-700 border, 16px radius, 20px padding.
    Props: title (18px header), subtitle (13px muted line), flush (no padding, for edge-to-edge tables).
    Slot `actions`: controls on the right of the header row (only rendered with a title).
    Usage: <x-card :title="__('x')" :subtitle="__('y')"><x-slot:actions>...</x-slot:actions>...</x-card>
--}}
@props(['title' => null, 'subtitle' => null, 'flush' => false, 'actions' => null])

<section {{ $attributes->class(['rounded-card border border-navy-700 bg-navy-900 shadow-card', 'p-5' => ! $flush]) }}>
    @if ($title)
        <div @class(['panel-header', 'mb-4' => ! $flush, '!mb-0 p-5 pb-4' => $flush])>
            <div class="min-w-0">
                <h2 class="panel-title">{{ $title }}</h2>
                @if ($subtitle)
                    <p class="panel-subtitle">{{ $subtitle }}</p>
                @endif
            </div>
            @if ($actions)
                <div class="flex shrink-0 items-center gap-2">{{ $actions }}</div>
            @endif
        </div>
    @endif
    {{ $slot }}
</section>
