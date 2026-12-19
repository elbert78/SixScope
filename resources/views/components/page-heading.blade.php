{{--
    Page heading row: the page's single h1 (32/40), an optional contextual chip, optional subtitle, actions on the right.
    The layout detects `data-page-heading` and demotes its header title from h1.
    Props: title, chip (short context such as '7 days' or a count), subtitle (13-14px muted line).
    Slot `actions`: buttons/controls aligned right. Default slot: extra inline content after the chip.
    Usage: <x-page-heading :title="__('nav.items.overview')" chip="1M"><x-slot:actions><a class="btn-secondary">...</a></x-slot:actions></x-page-heading>
--}}
@props(['title', 'chip' => null, 'subtitle' => null, 'actions' => null])

<div {{ $attributes->class('mb-6 flex flex-wrap items-center justify-between gap-x-6 gap-y-3') }} data-page-heading>
    <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="page-heading">{{ $title }}</h1>
            @if (filled($chip))
                <span class="chip" data-page-chip>{{ $chip }}</span>
            @endif
            {{ $slot }}
        </div>
        @if (filled($subtitle))
            <p class="mt-1 text-sm text-muted">{{ $subtitle }}</p>
        @endif
    </div>
    @if ($actions)
        <div class="flex shrink-0 flex-wrap items-center gap-2">{{ $actions }}</div>
    @endif
</div>
