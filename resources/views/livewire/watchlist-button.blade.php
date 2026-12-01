<div @class(['inline-flex flex-col', 'items-start' => ! $compact])>
    <button type="button" wire:click="toggle" wire:loading.attr="disabled"
        @class([
            'btn-secondary' => $watching,
            'btn' => ! $watching,
            '!px-2 !py-1 !text-xs' => $compact,
        ])
        title="{{ $watching ? 'Remove from Watchlist' : 'Add to Watchlist' }}">
        @if ($compact)
            {{ $watching ? '★' : '☆' }}<span class="sr-only">{{ $watching ? 'Remove from Watchlist' : 'Add to Watchlist' }}</span>
        @else
            {{ $watching ? '★ Remove from Watchlist' : '☆ Add to Watchlist' }}
        @endif
    </button>
    @if ($message)
        <p @class(['mt-1 text-xs', 'text-negative' => $failed, 'text-positive' => ! $failed]) role="status">{{ $message }}</p>
    @endif
</div>
