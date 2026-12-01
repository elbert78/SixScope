<div class="relative" x-data="{ open: true }" @click.outside="open = false" @keydown.escape="open = false">
    <input
        type="search"
        wire:model.live.debounce.200ms="query"
        @focus="open = true"
        placeholder="Search stocks (e.g. BBCA)"
        autocomplete="off"
        aria-label="Search stocks"
        class="input"
    >

    @if (trim($query) !== '')
        <div x-show="open" class="absolute left-0 right-0 z-30 mt-1 overflow-hidden rounded-lg border border-navy-600 bg-navy-800 shadow-lg">
            @forelse ($results as $result)
                <a href="{{ route('stocks.show', $result) }}" wire:navigate class="flex items-baseline gap-2 px-3 py-2 text-sm hover:bg-navy-700">
                    <span class="font-semibold">{{ $result->ticker }}</span>
                    <span class="truncate text-gray-400">{{ $result->name }}</span>
                </a>
            @empty
                <p class="px-3 py-2 text-sm text-gray-400">No matching stocks</p>
            @endforelse
        </div>
    @endif
</div>
