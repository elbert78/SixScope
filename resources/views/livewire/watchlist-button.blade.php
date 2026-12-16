@php
    $label = $watching ? __('watchlist.remove_button') : __('watchlist.add_button');
@endphp
<div @class(['inline-flex flex-col', 'items-start' => ! $compact])>
    <button type="button" wire:click="toggle" wire:loading.attr="disabled"
        @class([
            'btn-secondary' => $watching,
            'btn' => ! $watching,
            'btn-sm !px-2' => $compact,
        ])
        title="{{ $label }}">
        <x-icon name="star" @class(['size-4', 'fill-current text-accent' => $watching]) />
        @if ($compact)
            <span class="sr-only">{{ $label }}</span>
        @else
            {{ $label }}
        @endif
    </button>
    @if ($message)
        <p @class(['mt-1 text-xs', 'text-negative' => $failed, 'text-positive' => ! $failed]) role="status">{{ $message }}</p>
    @endif
</div>
