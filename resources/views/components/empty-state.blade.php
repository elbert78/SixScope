{{--
    Empty state: solid card, 40px icon tile, optional heading, one sentence (the slot), optional action.
    Props: icon (x-icon name, default 'inbox'), title (short heading), compact (80-110px, no icon tile),
           embedded (no border/fill, for use inside an x-card).
    Slot `action`: the existing primary action (e.g. <a class="btn">...</a>).
    Usage: <x-empty-state icon="star" :title="__('watchlist.empty_title')">{{ __('watchlist.empty') }}<x-slot:action>...</x-slot:action></x-empty-state>
--}}
@props(['icon' => 'inbox', 'title' => null, 'compact' => false, 'embedded' => false, 'action' => null])

<div {{ $attributes->class([
    'flex flex-col items-center justify-center rounded-card text-center text-sm text-muted',
    'border border-line bg-navy-900' => ! $embedded,
    'min-h-[180px] gap-3 px-6 py-8' => ! $compact,
    'min-h-24 gap-2 px-4 py-5' => $compact,
]) }} data-empty-state>
    @unless ($compact)
        <span class="icon-tile icon-tile-lg icon-tile-neutral text-muted" aria-hidden="true"><x-icon :name="$icon" class="size-5" /></span>
    @endunless
    @if ($title)
        <p class="text-base font-semibold text-primary">{{ $title }}</p>
    @endif
    <div class="max-w-md">{{ $slot }}</div>
    @if ($action)
        <div class="mt-1 flex items-center gap-2">{{ $action }}</div>
    @endif
</div>
